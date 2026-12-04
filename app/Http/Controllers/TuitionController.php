<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Student;
use App\Models\Tuition;
use App\Support\CsvHelper;
use App\Support\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TuitionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $month = $request->query('month');
        $year = $request->query('year');
        $search = trim((string) $request->query('search', ''));

        $tuitions = Tuition::with(['student', 'program'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->where('billing_month', (int) $month))
            ->when($year, fn ($q) => $q->where('billing_year', (int) $year))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('student_number', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('tuitions.index', [
            'tuitions' => $tuitions,
            'status' => $status,
            'month' => $month,
            'year' => $year,
            'search' => $search,
            'months' => Tuition::months(),
            'paymentMethods' => Tuition::paymentMethods(),
        ]);
    }

    public function create(): View
    {
        $students = Student::where('is_active', true)->orderBy('full_name')->get();
        $programs = Program::where('is_active', true)->orderBy('name')->get();

        return view('tuitions.create', [
            'students' => $students,
            'programs' => $programs,
            'months' => Tuition::months(),
            'paymentMethods' => Tuition::paymentMethods(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'billing_month' => ['required', 'integer', 'min:1', 'max:12'],
            'billing_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'status' => ['required', Rule::in([Tuition::STATUS_PAID, Tuition::STATUS_UNPAID])],
            'payment_method' => ['nullable', Rule::in(array_keys(Tuition::PAYMENT_METHODS))],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'student_id.required' => 'Siswa wajib dipilih.',
            'billing_month.required' => 'Bulan tagihan wajib dipilih.',
            'billing_year.required' => 'Tahun tagihan wajib diisi.',
            'amount.required' => 'Nominal SPP wajib diisi.',
            'due_date.required' => 'Tanggal jatuh tempo wajib diisi.',
        ]);

        $isPaid = $validated['status'] === Tuition::STATUS_PAID;

        Tuition::create([
            'invoice_number' => Tuition::generateInvoiceNumber((int) $validated['billing_year'], (int) $validated['billing_month']),
            'student_id' => $validated['student_id'],
            'program_id' => $validated['program_id'] ?? null,
            'billing_month' => $validated['billing_month'],
            'billing_year' => $validated['billing_year'],
            'amount' => (int) round((float) $validated['amount']),
            'due_date' => $validated['due_date'],
            'status' => $validated['status'],
            'paid_at' => $isPaid ? ($validated['paid_at'] ?? now()->toDateString()) : null,
            'payment_method' => $isPaid ? ($validated['payment_method'] ?? 'cash') : null,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => $isPaid ? $request->user()->id : null,
        ]);

        return redirect()
            ->route('tuitions.index')
            ->with('success', 'Tagihan SPP berhasil dibuat.');
    }

    public function generateMonthly(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billing_month' => ['required', 'integer', 'min:1', 'max:12'],
            'billing_year' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $month = (int) $validated['billing_month'];
        $year = (int) $validated['billing_year'];
        $dueDate = sprintf('%04d-%02d-10', $year, $month);

        $createdCount = 0;

        DB::transaction(function () use ($month, $year, $dueDate, &$createdCount) {
            $students = Student::with(['courseClasses.program'])
                ->where('is_active', true)
                ->get();

            foreach ($students as $student) {
                $programs = $student->courseClasses
                    ->where('is_active', true)
                    ->pluck('program')
                    ->filter()
                    ->unique('id');

                foreach ($programs as $program) {
                    $exists = Tuition::where('student_id', $student->id)
                        ->where('program_id', $program->id)
                        ->where('billing_month', $month)
                        ->where('billing_year', $year)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    Tuition::create([
                        'invoice_number' => Tuition::generateInvoiceNumber($year, $month),
                        'student_id' => $student->id,
                        'program_id' => $program->id,
                        'billing_month' => $month,
                        'billing_year' => $year,
                        'amount' => $program->monthly_fee,
                        'due_date' => $dueDate,
                        'status' => Tuition::STATUS_UNPAID,
                    ]);

                    $createdCount++;
                }
            }
        });

        return redirect()
            ->route('tuitions.index', ['month' => $month, 'year' => $year])
            ->with('success', "Berhasil membuat {$createdCount} tagihan SPP baru untuk periode tersebut.");
    }

    public function markPaid(Request $request, Tuition $tuition): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Tuition::PAYMENT_METHODS))],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $tuition->update([
            'status' => Tuition::STATUS_PAID,
            'payment_method' => $validated['payment_method'],
            'paid_at' => $validated['paid_at'],
            'notes' => $validated['notes'] ?? $tuition->notes,
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('tuitions.index')
            ->with('success', "Pembayaran SPP {$tuition->invoice_number} berhasil dicatat Lunas.");
    }

    public function destroy(Tuition $tuition): RedirectResponse
    {
        $tuition->delete();

        return redirect()
            ->route('tuitions.index')
            ->with('success', 'Data tagihan SPP berhasil dihapus.');
    }

    public function receipt(Tuition $tuition): View
    {
        $tuition->load(['student', 'program', 'recorder']);

        return view('prints.tuition-receipt', compact('tuition'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $status = $request->query('status');
        $month = $request->query('month');
        $year = $request->query('year');

        $tuitions = Tuition::with(['student', 'program'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->where('billing_month', (int) $month))
            ->when($year, fn ($q) => $q->where('billing_year', (int) $year))
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->get();

        $filename = 'laporan-spp-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($tuitions) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No Invoice', 'NIS', 'Nama Siswa', 'Program', 'Periode',
                'Nominal (' . Currency::symbol() . ')', 'Jatuh Tempo', 'Status', 'Tanggal Bayar', 'Metode Pembayaran',
            ]);

            foreach ($tuitions as $t) {
                fputcsv($handle, CsvHelper::sanitizeRow([
                    $t->invoice_number,
                    $t->student->student_number,
                    $t->student->full_name,
                    $t->program?->name ?? 'Umum',
                    $t->periodLabel(),
                    $t->amount,
                    $t->due_date->format('Y-m-d'),
                    $t->status === Tuition::STATUS_PAID ? 'Lunas' : 'Belum Lunas',
                    $t->paid_at?->format('Y-m-d') ?? '',
                    $t->paymentMethodLabel(),
                ]));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

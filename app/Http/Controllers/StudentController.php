<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Student;
use App\Models\User;
use App\Support\CsvHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $students = Student::with(['courseClasses.program', 'attendances', 'user'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%")
                        ->orWhere('parent_name', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('students.index', compact('students', 'search', 'status'));
    }

    public function create(): View
    {
        $classes = CourseClass::with('program')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $suggestedNumber = Student::generateStudentNumber();

        return view('students.create', compact('classes', 'suggestedNumber'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateStudent($request);
        $classIds = $request->input('class_ids', []);

        $created = DB::transaction(function () use ($validated, $request, $classIds) {
            $photoPath = $request->hasFile('photo')
                ? $request->file('photo')->store('students/photos', 'public')
                : null;

            $student = Student::create([
                'student_number' => ! empty($validated['student_number']) ? $validated['student_number'] : Student::generateStudentNumber(),
                'full_name' => $validated['full_name'],
                'birth_date' => $validated['birth_date'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'photo_path' => $photoPath,
                'phone' => $validated['phone'] ?? null,
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'joined_at' => $validated['joined_at'] ?? now()->toDateString(),
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->syncClasses($student, $classIds);
            $user = $student->provisionLoginAccount($validated['email'] ?? null);

            return [$student, $user];
        });

        [$student, $user] = $created;

        return redirect()
            ->route('students.index')
            ->with('success', __('app.student_created_with_account', [
                'email' => $user->email,
                'password' => $student->student_number,
            ]));
    }

    public function show(Student $student): View
    {
        $student->load([
            'user',
            'courseClasses.program',
            'courseClasses.tutor',
            'tuitions.program',
            'certificates.program',
            'attendances.teachingSession.courseClass',
        ]);

        return view('students.show', compact('student'));
    }

    public function edit(Student $student): View
    {
        $classes = CourseClass::with('program')->orderBy('name')->get();
        $enrolledClassIds = $student->courseClasses()->pluck('course_classes.id')->toArray();

        return view('students.edit', compact('student', 'classes', 'enrolledClassIds'));
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $validated = $this->validateStudent($request, $student->id);
        $classIds = $request->input('class_ids', []);

        DB::transaction(function () use ($student, $validated, $request, $classIds) {
            $photoPath = $student->photo_path;

            if ($request->boolean('remove_photo') && $photoPath) {
                Storage::disk('public')->delete($photoPath);
                $photoPath = null;
            }

            if ($request->hasFile('photo')) {
                if ($photoPath) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $request->file('photo')->store('students/photos', 'public');
            }

            $student->update([
                'student_number' => ! empty($validated['student_number']) ? $validated['student_number'] : $student->student_number,
                'full_name' => $validated['full_name'],
                'birth_date' => $validated['birth_date'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'photo_path' => $photoPath,
                'phone' => $validated['phone'] ?? null,
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'joined_at' => $validated['joined_at'] ?? $student->joined_at,
                'is_active' => $request->boolean('is_active'),
            ]);

            $this->syncClasses($student, $classIds);
        });

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Data siswa dan pendaftaran kelas berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->photo_path) {
            Storage::disk('public')->delete($student->photo_path);
        }

        $linkedUser = $student->user;
        $student->delete();
        $linkedUser?->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    public function resetPassword(Student $student): RedirectResponse
    {
        $user = $student->user;

        if (! $user) {
            $user = $student->provisionLoginAccount();
        } else {
            $user->update([
                'password' => Hash::make($student->student_number),
            ]);
        }

        return back()->with('success', __('app.student_password_reset_success', [
            'email' => $user->email,
            'password' => $student->student_number,
        ]));
    }

    public function idCard(Request $request, Student $student): View
    {
        $student->load(['courseClasses.program', 'user']);
        $blankPhoto = $request->boolean('blank_photo');

        return view('prints.student-id-card', compact('student', 'blankPhoto'));
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'data-siswa-' . now()->format('Y-m-d') . '.csv';
        $students = Student::with(['courseClasses', 'attendances'])->orderBy('student_number')->get();

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'NIS', 'Nama Lengkap', 'Jenis Kelamin', 'Tanggal Lahir',
                'No HP', 'Nama Wali', 'No HP Wali', 'Alamat', 'Kelas', 'Kehadiran (%)', 'Status',
            ]);

            foreach ($students as $student) {
                $pct = $student->attendancePercentage();
                fputcsv($handle, CsvHelper::sanitizeRow([
                    $student->student_number,
                    $student->full_name,
                    $student->genderLabel(),
                    $student->birth_date?->format('Y-m-d') ?? '',
                    $student->phone ?? '',
                    $student->parent_name ?? '',
                    $student->parent_phone ?? '',
                    $student->address ?? '',
                    $student->courseClasses->pluck('name')->implode('; '),
                    $pct !== null ? $pct . '%' : '-',
                    $student->is_active ? 'Aktif' : 'Nonaktif',
                ]));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['full_name', 'email', 'gender', 'birth_date', 'phone', 'parent_name', 'parent_phone', 'address']);
            fputcsv($handle, ['Bima Sakti', 'bima.sakti@example.com', 'male', '2009-05-15', '081234567801', 'Surya Sakti', '081234567802', 'Jl. Merdeka No. 10, Jakarta']);
            fputcsv($handle, ['Putri Ayu', '', 'female', '2010-08-22', '081234567803', 'Dewi Lestari', '081234567804', 'Jl. Sudirman No. 25, Depok']);
            fclose($handle);
        }, 'template-import-siswa.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih file CSV terlebih dahulu.',
            'csv_file.mimes' => 'Format file harus berupa CSV (.csv).',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if (! $lines || count($lines) < 2) {
            return back()->with('error', 'File CSV kosong atau tidak memiliki baris data.');
        }

        if (count($lines) > 1001) {
            return back()->with('error', 'Maksimal 1.000 baris data per import CSV.');
        }

        $firstLine = ltrim($lines[0], "\xEF\xBB\xBF");
        $delimiter = str_contains($firstLine, ';') ? ';' : ',';
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($firstLine, $delimiter));

        if (! in_array('full_name', $headers, true)) {
            return back()->with('error', 'Kolom wajib "full_name" tidak ditemukan pada header CSV.');
        }

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($lines, $headers, $delimiter, &$imported, &$skipped) {
            foreach (array_slice($lines, 1) as $line) {
                $row = str_getcsv($line, $delimiter);
                if (count($row) !== count($headers)) {
                    $skipped++;
                    continue;
                }

                $data = array_combine($headers, array_map('trim', $row));
                if (empty($data['full_name'])) {
                    $skipped++;
                    continue;
                }

                $email = ! empty($data['email']) ? strtolower($data['email']) : null;
                if ($email !== null && (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists())) {
                    $skipped++;
                    continue;
                }

                $genderRaw = strtolower($data['gender'] ?? '');
                $gender = match ($genderRaw) {
                    'male', 'l', 'laki-laki' => 'male',
                    'female', 'p', 'perempuan' => 'female',
                    default => null,
                };

                $birthDate = ! empty($data['birth_date']) && strtotime($data['birth_date'])
                    ? date('Y-m-d', strtotime($data['birth_date']))
                    : null;

                $student = Student::create([
                    'student_number' => Student::generateStudentNumber(),
                    'full_name' => $data['full_name'],
                    'gender' => $gender,
                    'birth_date' => $birthDate,
                    'phone' => ($data['phone'] ?? '') ?: null,
                    'parent_name' => ($data['parent_name'] ?? '') ?: null,
                    'parent_phone' => ($data['parent_phone'] ?? '') ?: null,
                    'address' => ($data['address'] ?? '') ?: null,
                    'joined_at' => now()->toDateString(),
                    'is_active' => true,
                ]);

                $student->provisionLoginAccount($email);

                $imported++;
            }
        });

        $message = "Berhasil mengimpor {$imported} data siswa.";
        if ($skipped > 0) {
            $message .= " ({$skipped} baris dilewati karena format tidak valid.)";
        }

        return redirect()->route('students.index')->with('success', $message);
    }

    private function syncClasses(Student $student, array $classIds): void
    {
        $syncData = [];
        foreach ($classIds as $classId) {
            $syncData[$classId] = [
                'enrolled_at' => now()->toDateString(),
                'status' => 'active',
            ];
        }
        $student->courseClasses()->sync($syncData);
    }

    private function validateStudent(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'student_number' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('students', 'student_number')->ignore($ignoreId),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($ignoreId ? Student::find($ignoreId)?->user_id : null),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'joined_at' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['exists:course_classes,id'],
        ], [
            'student_number.unique' => 'Nomor Induk Siswa (NIS) sudah terdaftar.',
            'full_name.required' => 'Nama lengkap siswa wajib diisi.',
            'photo.image' => 'File foto harus berupa gambar (JPG/PNG).',
            'photo.mimes' => 'Format foto harus JPG atau PNG.',
            'photo.max' => 'Ukuran foto maksimal 2MB.',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\InstitutionSetting;
use App\Models\Program;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(): View
    {
        $certificates = Certificate::with(['student', 'program'])
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('certificates.index', compact('certificates'));
    }

    public function create(): View
    {
        $students = Student::orderBy('full_name')->get();
        $programs = Program::orderBy('name')->get();
        $suggestedNumber = Certificate::generateCertificateNumber();

        return view('certificates.create', compact('students', 'programs', 'suggestedNumber'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'certificate_number' => ['nullable', 'string', 'max:50', 'unique:certificates,certificate_number'],
            'student_id' => ['required', 'exists:students,id'],
            'program_id' => ['required', 'exists:programs,id'],
            'issued_date' => ['required', 'date'],
            'predicate' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ], [
            'student_id.required' => 'Siswa wajib dipilih.',
            'program_id.required' => 'Program kursus wajib dipilih.',
            'issued_date.required' => 'Tanggal terbit wajib diisi.',
            'certificate_number.unique' => 'Nomor sertifikat sudah digunakan.',
        ]);

        Certificate::create([
            'certificate_number' => $validated['certificate_number'] ?: Certificate::generateCertificateNumber(),
            'student_id' => $validated['student_id'],
            'program_id' => $validated['program_id'],
            'issued_date' => $validated['issued_date'],
            'predicate' => $validated['predicate'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('certificates.index')
            ->with('success', 'Sertifikat kelulusan berhasil diterbitkan.');
    }

    public function destroy(Certificate $certificate): RedirectResponse
    {
        $certificate->delete();

        return redirect()
            ->route('certificates.index')
            ->with('success', 'Data sertifikat berhasil dihapus.');
    }

    public function print(Certificate $certificate): View
    {
        $certificate->load(['student', 'program']);

        return view('prints.certificate', compact('certificate'));
    }

    public function design(): View
    {
        $setting = InstitutionSetting::current();

        return view('certificates.design', compact('setting'));
    }

    public function updateDesign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'certificate_bg' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_certificate_bg' => ['nullable', 'boolean'],
            'certificate_text_color' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'certificate_name_size' => ['nullable', 'integer', 'min:20', 'max:64'],
            'certificate_top_offset' => ['nullable', 'integer', 'min:0', 'max:240'],
            'certificate_show_predicate' => ['nullable', 'boolean'],
        ], [
            'certificate_bg.image' => __('app.cert_bg_mimes_error'),
            'certificate_bg.mimes' => __('app.cert_bg_mimes_error'),
            'certificate_bg.max' => __('app.cert_bg_max_error'),
        ]);

        $setting = InstitutionSetting::current();
        $certBgPath = $setting->certificate_bg_path;

        if ($request->boolean('remove_certificate_bg') && $certBgPath) {
            Storage::disk('public')->delete($certBgPath);
            $certBgPath = null;
        }

        if ($request->hasFile('certificate_bg')) {
            if ($certBgPath) {
                Storage::disk('public')->delete($certBgPath);
            }
            $certBgPath = $request->file('certificate_bg')->store('branding/certificates', 'public');
        }

        $setting->update([
            'certificate_bg_path' => $certBgPath,
            'certificate_text_color' => $validated['certificate_text_color'] ?? $setting->certificate_text_color ?? '#0F172A',
            'certificate_name_size' => $validated['certificate_name_size'] ?? $setting->certificate_name_size ?? 32,
            'certificate_top_offset' => $validated['certificate_top_offset'] ?? $setting->certificate_top_offset ?? 40,
            'certificate_show_predicate' => $request->boolean('certificate_show_predicate'),
        ]);

        return redirect()
            ->route('certificates.design')
            ->with('success', __('app.cert_design_saved'));
    }
}

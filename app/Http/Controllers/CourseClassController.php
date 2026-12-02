<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseClassController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $classes = CourseClass::with(['program', 'tutor'])
            ->withCount('students')
            ->when($user->isTutor(), fn ($q) => $q->where('tutor_id', $user->id))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10);

        return view('classes.index', compact('classes'));
    }

    public function create(): View
    {
        $programs = Program::where('is_active', true)->orderBy('name')->get();
        $tutors = User::where('role', User::ROLE_TUTOR)->where('is_active', true)->orderBy('name')->get();

        return view('classes.create', compact('programs', 'tutors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $validated['is_active'] = $request->boolean('is_active', true);

        CourseClass::create($validated);

        return redirect()
            ->route('classes.index')
            ->with('success', 'Kelas / Batch baru berhasil ditambahkan.');
    }

    public function show(Request $request, CourseClass $courseClass): View
    {
        if ($request->user()->isTutor() && $courseClass->tutor_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        $courseClass->load([
            'program',
            'tutor',
            'students' => fn ($q) => $q->orderBy('full_name'),
            'teachingSessions' => fn ($q) => $q->withCount('attendances')->orderByDesc('session_date')->limit(10),
        ]);

        return view('classes.show', compact('courseClass'));
    }

    public function edit(CourseClass $courseClass): View
    {
        $programs = Program::orderBy('name')->get();
        $tutors = User::where('role', User::ROLE_TUTOR)->orderBy('name')->get();

        return view('classes.edit', compact('courseClass', 'programs', 'tutors'));
    }

    public function update(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $validated = $this->validateClass($request);
        $validated['is_active'] = $request->boolean('is_active');

        $courseClass->update($validated);

        return redirect()
            ->route('classes.index')
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        $courseClass->delete();

        return redirect()
            ->route('classes.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }

    private function validateClass(Request $request): array
    {
        return $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'tutor_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_TUTOR)],
            'name' => ['required', 'string', 'max:255'],
            'schedule_days' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
        ], [
            'program_id.required' => 'Program kursus wajib dipilih.',
            'name.required' => 'Nama kelas / batch wajib diisi.',
            'schedule_days.required' => 'Hari jadwal wajib diisi.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'capacity.required' => 'Kapasitas kelas wajib diisi.',
        ]);
    }
}

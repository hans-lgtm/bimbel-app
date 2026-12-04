<?php

namespace App\Http\Controllers;

use App\Models\TeachingSession;
use App\Models\Tuition;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TutorController extends Controller
{
    public function index(): View
    {
        $tutors = User::where('role', User::ROLE_TUTOR)
            ->withCount('courseClasses')
            ->orderBy('name')
            ->paginate(12);

        return view('tutors.index', compact('tutors'));
    }

    public function recap(Request $request): View
    {
        $month = (int) $request->query('month', now()->month);
        $year = (int) $request->query('year', now()->year);

        $tutors = User::where('role', User::ROLE_TUTOR)
            ->withCount('courseClasses')
            ->orderBy('name')
            ->get();

        $sessions = TeachingSession::whereYear('session_date', $year)
            ->whereMonth('session_date', $month)
            ->get();

        $billableSessions = $sessions->filter(fn (TeachingSession $s) => $s->isBillableForHonor());
        $unheldSessionsCount = $sessions->count() - $billableSessions->count();

        foreach ($tutors as $tutor) {
            $regularCount = $billableSessions
                ->where('status', TeachingSession::STATUS_COMPLETED)
                ->where('tutor_id', $tutor->id)
                ->count();

            $substituteCount = $billableSessions
                ->where('status', TeachingSession::STATUS_SUBSTITUTED)
                ->where('substitute_tutor_id', $tutor->id)
                ->count();

            $tutor->regular_sessions_count = $regularCount;
            $tutor->substitute_sessions_count = $substituteCount;
            $tutor->credited_sessions_count = $regularCount + $substituteCount;
        }

        return view('tutors.recap', [
            'tutors' => $tutors,
            'month' => $month,
            'year' => $year,
            'months' => Tuition::months(),
            'unheldSessionsCount' => $unheldSessionsCount,
        ]);
    }

    public function create(): View
    {
        return view('tutors.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'honor_per_session' => ['required', 'numeric', 'min:0'],
        ], [
            'name.required' => 'Nama tutor wajib diisi.',
            'email.required' => 'Email tutor wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'honor_per_session.required' => 'Tarif honor per sesi wajib diisi.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => User::ROLE_TUTOR,
            'phone' => $validated['phone'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'honor_per_session' => (int) round((float) $validated['honor_per_session']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('tutors.index')
            ->with('success', 'Akun tutor baru berhasil ditambahkan.');
    }

    public function edit(User $tutor): View
    {
        abort_unless($tutor->isTutor(), 404);

        return view('tutors.edit', compact('tutor'));
    }

    public function update(Request $request, User $tutor): RedirectResponse
    {
        abort_unless($tutor->isTutor(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($tutor->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'honor_per_session' => ['required', 'numeric', 'min:0'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'honor_per_session' => (int) round((float) $validated['honor_per_session']),
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $tutor->update($data);

        return redirect()
            ->route('tutors.index')
            ->with('success', 'Data tutor berhasil diperbarui.');
    }

    public function destroy(User $tutor): RedirectResponse
    {
        abort_unless($tutor->isTutor(), 404);

        $tutor->delete();

        return redirect()
            ->route('tutors.index')
            ->with('success', 'Akun tutor berhasil dihapus.');
    }
}

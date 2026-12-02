<?php

namespace App\Http\Controllers;

use App\Mail\SessionCancelledMail;
use App\Models\Attendance;
use App\Models\CourseClass;
use App\Models\SessionNotification;
use App\Models\TeachingSession;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $classes = CourseClass::with('program')
            ->where('is_active', true)
            ->when($user->isTutor(), fn ($q) => $q->where('tutor_id', $user->id))
            ->orderBy('name')
            ->get();

        $sessions = TeachingSession::with(['courseClass.program', 'tutor', 'substituteTutor'])
            ->withCount([
                'attendances',
                'attendances as present_count' => fn ($q) => $q->where('status', Attendance::STATUS_PRESENT),
            ])
            ->when($user->isTutor(), fn ($q) => $q->where(function ($sub) use ($user) {
                $sub->whereHas('courseClass', fn ($cq) => $cq->where('tutor_id', $user->id))
                    ->orWhere('substitute_tutor_id', $user->id);
            }))
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('attendances.index', compact('classes', 'sessions'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $classes = CourseClass::with('program')
            ->where('is_active', true)
            ->when($user->isTutor(), fn ($q) => $q->where('tutor_id', $user->id))
            ->orderBy('name')
            ->get();

        $tutors = User::where('role', User::ROLE_TUTOR)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedClassId = $request->query('course_class_id');
        $sessionDate = $request->query('session_date', now()->toDateString());

        $selectedClass = null;
        $existingSession = null;
        $students = collect();
        $existingAttendances = collect();

        if ($selectedClassId) {
            $selectedClass = CourseClass::with(['program', 'students' => fn ($q) => $q->where('is_active', true)->orderBy('full_name')])
                ->findOrFail($selectedClassId);

            if ($user->isTutor() && $selectedClass->tutor_id !== $user->id) {
                abort(403, 'Anda tidak memiliki akses ke kelas ini.');
            }

            $existingSession = TeachingSession::where('course_class_id', $selectedClass->id)
                ->whereDate('session_date', $sessionDate)
                ->first();

            $students = $selectedClass->students;

            if ($existingSession) {
                $existingAttendances = $existingSession->attendances()
                    ->get()
                    ->keyBy('student_id');
            }
        }

        return view('attendances.create', [
            'classes' => $classes,
            'tutors' => $tutors,
            'selectedClass' => $selectedClass,
            'sessionDate' => $sessionDate,
            'existingSession' => $existingSession,
            'students' => $students,
            'existingAttendances' => $existingAttendances,
            'statusLabels' => Attendance::STATUS_LABELS,
            'sessionStatuses' => TeachingSession::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validStatuses = array_keys(Attendance::STATUS_LABELS);

        $validated = $request->validate([
            'course_class_id' => ['required', 'exists:course_classes,id'],
            'session_date' => ['required', 'date'],
            'status' => ['required', Rule::in(TeachingSession::STATUSES)],
            'substitute_tutor_id' => [
                'nullable',
                'required_if:status,' . TeachingSession::STATUS_SUBSTITUTED,
                Rule::exists('users', 'id')->where('role', User::ROLE_TUTOR),
            ],
            'rescheduled_to' => ['nullable', 'required_if:status,' . TeachingSession::STATUS_RESCHEDULED, 'date'],
            'topic' => ['required', 'string', 'max:255'],
            'journal_notes' => ['nullable', 'string'],
            'attendances' => ['nullable', 'array'],
            'attendances.*.status' => ['required', Rule::in($validStatuses)],
            'attendances.*.notes' => ['nullable', 'string', 'max:255'],
        ], [
            'course_class_id.required' => 'Kelas wajib dipilih.',
            'session_date.required' => 'Tanggal pertemuan wajib diisi.',
            'status.required' => 'Status sesi wajib dipilih.',
            'substitute_tutor_id.required_if' => __('app.substitute_tutor_required'),
            'rescheduled_to.required_if' => __('app.rescheduled_to_required'),
            'topic.required' => 'Materi / topik atau keterangan sesi wajib diisi.',
        ]);

        $courseClass = CourseClass::findOrFail($validated['course_class_id']);
        $user = $request->user();

        if ($user->isTutor() && $courseClass->tutor_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        $session = DB::transaction(function () use ($validated, $courseClass, $user) {
            $session = TeachingSession::where('course_class_id', $courseClass->id)
                ->whereDate('session_date', $validated['session_date'])
                ->first();

            $status = $validated['status'];
            $sessionData = [
                'tutor_id' => $courseClass->tutor_id ?? $user->id,
                'status' => $status,
                'substitute_tutor_id' => $status === TeachingSession::STATUS_SUBSTITUTED ? $validated['substitute_tutor_id'] : null,
                'rescheduled_to' => $status === TeachingSession::STATUS_RESCHEDULED ? $validated['rescheduled_to'] : null,
                'topic' => $validated['topic'],
                'journal_notes' => $validated['journal_notes'] ?? null,
            ];

            if ($session) {
                $session->update($sessionData);
            } else {
                $session = TeachingSession::create([
                    'course_class_id' => $courseClass->id,
                    'session_date' => $validated['session_date'],
                    ...$sessionData,
                ]);
            }

            // If session was cancelled or rescheduled, do not record student absences
            if (! $session->isBillableForHonor()) {
                $session->attendances()->delete();

                if ($session->status === TeachingSession::STATUS_CANCELLED) {
                    $this->dispatchCancellationNotifications($session, $courseClass);
                } else {
                    SessionNotification::where('teaching_session_id', $session->id)
                        ->where('type', SessionNotification::TYPE_CANCELLED)
                        ->delete();
                }

                return $session;
            }

            SessionNotification::where('teaching_session_id', $session->id)
                ->where('type', SessionNotification::TYPE_CANCELLED)
                ->delete();

            $enrolledIds = $courseClass->students()->pluck('students.id')->toArray();

            foreach ($validated['attendances'] ?? [] as $studentId => $entry) {
                if (! in_array((int) $studentId, $enrolledIds, true)) {
                    continue;
                }

                Attendance::updateOrCreate(
                    [
                        'teaching_session_id' => $session->id,
                        'student_id' => (int) $studentId,
                    ],
                    [
                        'status' => $entry['status'],
                        'notes' => $entry['notes'] ?? null,
                    ]
                );
            }

            return $session;
        });

        return redirect()
            ->route('attendances.show', $session)
            ->with('success', 'Absensi siswa dan jurnal mengajar berhasil disimpan.');
    }

    public function show(Request $request, TeachingSession $session): View
    {
        $user = $request->user();
        $session->load(['courseClass.program', 'tutor', 'substituteTutor', 'attendances.student', 'notifications']);

        if ($user->isTutor() && $session->courseClass->tutor_id !== $user->id && $session->substitute_tutor_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke jurnal kelas ini.');
        }

        return view('attendances.show', [
            'session' => $session,
            'statusLabels' => Attendance::STATUS_LABELS,
        ]);
    }

    /**
     * Create targeted in-app notifications (and safely send external emails) only for active students enrolled in this class.
     */
    private function dispatchCancellationNotifications(TeachingSession $session, CourseClass $courseClass): void
    {
        $session->loadMissing('courseClass');
        $enrolledStudents = $courseClass->students()
            ->with('user')
            ->where('is_active', true)
            ->get();

        $title = __('app.cancel_notif_title', [
            'class' => $courseClass->name,
            'date' => $session->session_date->format('d/m/Y'),
        ]);
        $message = $session->topic . ($session->journal_notes ? " — {$session->journal_notes}" : '');

        foreach ($enrolledStudents as $student) {
            $notification = SessionNotification::firstOrCreate(
                [
                    'teaching_session_id' => $session->id,
                    'student_id' => $student->id,
                    'type' => SessionNotification::TYPE_CANCELLED,
                ],
                [
                    'title' => $title,
                    'message' => $message,
                    'email_sent' => false,
                ]
            );

            if (! $notification->wasRecentlyCreated) {
                $notification->update([
                    'title' => $title,
                    'message' => $message,
                ]);
                continue;
            }

            if ($student->hasExternalEmail()) {
                try {
                    Mail::to($student->user->email)->send(new SessionCancelledMail($session, $student));
                    $notification->update(['email_sent' => true]);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            if ($student->user) {
                app(WebPushService::class)->sendToUser($student->user, [
                    'title' => $title,
                    'body' => $message,
                    'url' => route('dashboard'),
                    'tag' => 'session-cancelled-' . $session->id,
                ]);
            }
        }
    }
}

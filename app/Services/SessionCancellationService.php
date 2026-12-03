<?php

namespace App\Services;

use App\Mail\SessionCancelledMail;
use App\Models\CourseClass;
use App\Models\SessionNotification;
use App\Models\TeachingSession;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SessionCancellationService
{
    public function __construct(
        private readonly WebPushService $webPushService,
    ) {
    }

    /**
     * Dispatch in-app, email, and Web Push notifications to all active students
     * enrolled in the cancelled class session, regardless of whether Admin or Tutor cancelled it.
     */
    public function notifyEnrolledStudents(TeachingSession $session, CourseClass $courseClass, User $actor): int
    {
        $session->loadMissing('courseClass');

        $enrolledStudents = $courseClass->students()
            ->with(['user.pushSubscriptions'])
            ->where('students.is_active', true)
            ->get();

        $title = __('app.cancel_notif_title', [
            'class' => $courseClass->name,
            'date' => $session->session_date->format('d/m/Y'),
        ]);
        $message = $session->topic . ($session->journal_notes ? " — {$session->journal_notes}" : '');

        $recipientUsersWithPush = 0;
        $pushSentCount = 0;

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
            } elseif ($student->hasExternalEmail()) {
                try {
                    Mail::to($student->user->email)->send(new SessionCancelledMail($session, $student));
                    $notification->update(['email_sent' => true]);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            if ($student->user) {
                if ($student->user->pushSubscriptions->isNotEmpty()) {
                    $recipientUsersWithPush++;
                }

                $pushSentCount += $this->webPushService->sendToUser($student->user, [
                    'title' => $title,
                    'body' => $message,
                    'url' => route('dashboard'),
                    'tag' => 'session-cancelled-' . $session->id,
                ]);
            }
        }

        Log::info('Session cancellation notifications processed', [
            'actor_role' => $actor->role,
            'actor_id' => $actor->id,
            'course_class_id' => $courseClass->id,
            'teaching_session_id' => $session->id,
            'enrolled_students_count' => $enrolledStudents->count(),
            'push_recipient_users_count' => $recipientUsersWithPush,
            'push_sent_count' => $pushSentCount,
        ]);

        return $pushSentCount;
    }
}

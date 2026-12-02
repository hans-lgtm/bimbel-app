<?php

namespace App\Mail;

use App\Models\InstitutionSetting;
use App\Models\Student;
use App\Models\TeachingSession;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SessionCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TeachingSession $session,
        public Student $student,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('app.email_cancel_subject', [
                'class' => $this->session->courseClass->name,
                'date' => $this->session->session_date->format('d/m/Y'),
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.session-cancelled',
            with: [
                'institution' => InstitutionSetting::current(),
            ],
        );
    }
}

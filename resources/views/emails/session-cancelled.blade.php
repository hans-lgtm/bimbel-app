<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('app.session_status_cancelled') }}</title>
</head>
<body style="font-family: sans-serif; color: #0F172A; line-height: 1.6; padding: 24px;">
    <h2 style="margin-bottom: 4px;">{{ $institution->institution_name }}</h2>
    <p style="color: #64748B; font-size: 13px; margin-top: 0;">{{ __('app.cancel_notice_heading') }}</p>
    <hr style="border: 0; border-top: 1px solid #E2E8F0; margin: 16px 0;">

    <p>{{ __('app.email_greeting', ['name' => $student->full_name]) }}</p>
    <p>{{ __('app.email_cancel_intro') }}</p>

    <table style="border-collapse: collapse; width: 100%; max-width: 480px; margin: 16px 0;">
        <tr>
            <td style="padding: 6px 0; color: #64748B; width: 140px;">{{ __('app.nav_classes') }}</td>
            <td style="padding: 6px 0; font-weight: bold;">{{ $session->courseClass->name }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0; color: #64748B;">{{ __('app.session_date_label') }}</td>
            <td style="padding: 6px 0;">{{ $session->session_date->format('d F Y') }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0; color: #64748B;">{{ __('app.status') }}</td>
            <td style="padding: 6px 0; color: #B91C1C; font-weight: bold;">{{ __('app.session_status_cancelled') }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0; color: #64748B;">{{ __('app.cancel_reason_label') }}</td>
            <td style="padding: 6px 0;">{{ $session->topic }}</td>
        </tr>
    </table>

    @if($session->journal_notes)
        <p style="font-size: 13px; color: #475569;">{{ $session->journal_notes }}</p>
    @endif
</body>
</html>

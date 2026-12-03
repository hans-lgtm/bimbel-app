<?php

return [
    'vapid' => [
        'subject' => trim((string) env('VAPID_SUBJECT', 'mailto:' . env('MAIL_FROM_ADDRESS', 'admin@example.com'))),
        'public_key' => trim((string) env('VAPID_PUBLIC_KEY', '')) ?: null,
        'private_key' => trim((string) env('VAPID_PRIVATE_KEY', '')) ?: null,
    ],
];

<?php

declare(strict_types=1);

return [
    'client_id' => env('GOOGLE_CALENDAR_CLIENT_ID', ''),
    'client_secret' => env('GOOGLE_CALENDAR_CLIENT_SECRET', ''),
    'redirect_uri' => env('GOOGLE_CALENDAR_REDIRECT_URI', env('APP_URL', 'http://localhost:8000').'/booking/google/callback'),
    'webhook_url' => env('GOOGLE_CALENDAR_WEBHOOK_URL', env('APP_URL', 'http://localhost:8000').'/webhooks/google-calendar'),
    'scopes' => [
        'https://www.googleapis.com/auth/calendar',
        'https://www.googleapis.com/auth/calendar.events',
        'https://www.googleapis.com/auth/userinfo.email',
    ],
];


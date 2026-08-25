<?php

return [
    'device_cookie' => env('RSVP_DEVICE_COOKIE', 'rsvp_device'),
    'device_cookie_minutes' => (int) env('RSVP_DEVICE_COOKIE_MINUTES', 525600),

    'limits' => [
        'device_per_minute' => (int) env('RSVP_DEVICE_PER_MINUTE', 5),
        'ip_per_minute' => (int) env('RSVP_IP_PER_MINUTE', 10),
        'ip_per_hour' => (int) env('RSVP_IP_PER_HOUR', 30),
    ],

    'risk' => [
        'challenge_after' => (int) env('RSVP_CHALLENGE_AFTER_FAILURES', 2),
        'decay_seconds' => (int) env('RSVP_RISK_DECAY_SECONDS', 3600),
    ],

    'turnstile' => [
        'enabled' => filter_var(env('TURNSTILE_ENABLED', false), FILTER_VALIDATE_BOOL),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'expected_hostname' => env('TURNSTILE_EXPECTED_HOSTNAME'),
        'endpoint' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],
];

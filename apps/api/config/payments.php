<?php

return [
    'default_provider' => env('PAYMENT_PROVIDER', 'bachs'),

    'default_currency' => env('PAYMENT_DEFAULT_CURRENCY', 'NGN'),

    'providers' => [
        'bachs' => [
            'base_url' => env('BACHS_API_BASE_URL'),
            'public_key' => env('BACHS_PUBLIC_KEY'),
            'secret_key' => env('BACHS_SECRET_KEY'),
            'webhook_secret' => env('BACHS_WEBHOOK_SECRET'),
            'request_timeout_seconds' => (int) env('BACHS_REQUEST_TIMEOUT_SECONDS', 15),
        ],
    ],
];

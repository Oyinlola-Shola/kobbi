<?php

return [
    'checkout_success_url' => env('BACHS_CHECKOUT_SUCCESS_URL'),
    'checkout_cancel_url' => env('BACHS_CHECKOUT_CANCEL_URL'),
    'providers' => [
        'bachs' => [
            'base_url' => env('BACHS_API_BASE_URL', 'https://sandbox-api.bachs.io'),
            'platform_account_reference' => env('BACHS_PLATFORM_ACCOUNT_REFERENCE'),
            'secret_key' => env('BACHS_SECRET_KEY'),
            'webhook_secret' => env('BACHS_WEBHOOK_SECRET'),
            'request_timeout_seconds' => (int) env('BACHS_REQUEST_TIMEOUT_SECONDS', 15),
            'webhook_signature_tolerance_seconds' => (int) env('BACHS_WEBHOOK_SIGNATURE_TOLERANCE_SECONDS', 300),
            'onboarding_refresh_url' => env('BACHS_ONBOARDING_REFRESH_URL'),
            'onboarding_return_url' => env('BACHS_ONBOARDING_RETURN_URL'),
        ],
    ],
];

<?php

return [
    'refund_execution_enabled' => (bool) env('REFUND_EXECUTION_ENABLED', false),
    'withdrawal_execution_enabled' => (bool) env('WITHDRAWAL_EXECUTION_ENABLED', false),
    'withdrawal_fee_reserve_minor' => (int) env('WITHDRAWAL_FEE_RESERVE_MINOR', 0),
    'withdrawal_maximum_minor' => env('KOBBI_WITHDRAWAL_MAXIMUM_MINOR'),
    'withdrawal_daily_maximum_minor' => env('KOBBI_WITHDRAWAL_DAILY_MAXIMUM_MINOR'),
    'commission_basis_points' => env('KOBBI_COMMISSION_BASIS_POINTS'),
    'success_url' => env('KOBBI_PAYMENT_SUCCESS_URL'),
    'cancel_url' => env('KOBBI_PAYMENT_CANCEL_URL'),
    'providers' => [
        'bachs' => [
            'base_url' => env('BACHS_API_BASE_URL', 'https://sandbox-api.bachs.io'),
            'secret_key' => env('BACHS_SECRET_KEY'),
            'webhook_secret' => env('BACHS_WEBHOOK_SECRET'),
            'request_timeout_seconds' => (int) env('BACHS_REQUEST_TIMEOUT_SECONDS', 15),
            'webhook_signature_tolerance_seconds' => (int) env('BACHS_WEBHOOK_SIGNATURE_TOLERANCE_SECONDS', 300),
            'onboarding_refresh_url' => env('BACHS_ONBOARDING_REFRESH_URL'),
            'onboarding_return_url' => env('BACHS_ONBOARDING_RETURN_URL'),
        ],
    ],
];

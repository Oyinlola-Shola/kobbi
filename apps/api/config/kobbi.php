<?php

return [
    'commerce' => [
        'virtual_accounts_enabled' => (bool) env('COMMERCE_VIRTUAL_ACCOUNTS_ENABLED', false),
        'payment_collection_enabled' => (bool) env('COMMERCE_PAYMENT_COLLECTION_ENABLED', false),
        'commission_basis_points' => env('COMMERCE_COMMISSION_BASIS_POINTS') === null ? null : (int) env('COMMERCE_COMMISSION_BASIS_POINTS'),
        'unpaid_order_minutes' => (int) env('COMMERCE_UNPAID_ORDER_MINUTES', 30),
    ],

    'notifications' => [
        'email_delivery_enabled' => (bool) env('INBOX_EMAIL_DELIVERY_ENABLED', false),
    ],

    'activity' => [
        'retention_days' => (int) env('USER_ACTIVITY_RETENTION_DAYS', 90),
    ],

    'escrow' => [
        'automatic_receipt_confirmation_enabled' => (bool) env('ESCROW_AUTOMATIC_RECEIPT_CONFIRMATION_ENABLED', false),
        'automatic_receipt_confirmation_days_after_delivery' => (int) env('ESCROW_AUTOMATIC_RECEIPT_CONFIRMATION_DAYS_AFTER_DELIVERY', 7),
        'minimum_hold_hours_after_delivery' => (int) env('ESCROW_MINIMUM_HOLD_HOURS_AFTER_DELIVERY', 0),
    ],

    'media' => [
        'public_disk' => env('MEDIA_PUBLIC_DISK', 'r2_public'),
        'private_disk' => env('MEDIA_PRIVATE_DISK', 'r2_private'),
        'public_media_base_url' => env('MEDIA_PUBLIC_BASE_URL'),
        'upload_gateway_url' => env('MEDIA_UPLOAD_GATEWAY_URL'),
        'upload_grant_secret' => env('MEDIA_UPLOAD_GRANT_SECRET'),
        'signed_url_lifetime_minutes' => (int) env('MEDIA_SIGNED_URL_LIFETIME_MINUTES', 10),
    ],
];

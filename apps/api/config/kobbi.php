<?php

return [
    'advertising' => [
        'impression_cost_minor' => (int) env('ADVERTISING_IMPRESSION_COST_MINOR', 0),
        'click_cost_minor' => (int) env('ADVERTISING_CLICK_COST_MINOR', 0),
    ],
    'checkout' => [
        'unpaid_order_expiry_minutes' => (int) env('UNPAID_ORDER_EXPIRY_MINUTES', 30),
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
        'signed_url_lifetime_minutes' => (int) env('MEDIA_SIGNED_URL_LIFETIME_MINUTES', 10),
    ],
];

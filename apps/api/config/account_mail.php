<?php

return [
    'verification_url' => env('ACCOUNT_VERIFICATION_URL'),
    'password_reset_url' => env('ACCOUNT_PASSWORD_RESET_URL'),
    'store_member_invitation_url' => env('STORE_MEMBER_INVITATION_URL'),
    'verification_expiry_minutes' => 60,
    'password_reset_expiry_minutes' => 60,
];

<?php

declare(strict_types=1);

namespace App\Constants;

final class UserAccountFields
{
    public const array PROTECTED = [
        'id', 'userId', 'user_id', 'role', 'roles', 'platformRole', 'platform_role',
        'permissions', 'password', 'emailVerifiedAt', 'email_verified_at',
    ];

    public const array ADDRESS_COLUMNS = [
        'recipientName' => 'recipient_name', 'phoneNumber' => 'phone_number',
        'addressLine1' => 'address_line_1', 'addressLine2' => 'address_line_2',
        'city' => 'city', 'region' => 'region', 'postalCode' => 'postal_code',
        'countryCode' => 'country_code',
    ];

    public const array PREFERENCE_COLUMNS = [
        'language' => 'language', 'displayTheme' => 'display_theme',
        'emailNotifications' => 'email_notifications', 'pushNotifications' => 'push_notifications',
    ];
}

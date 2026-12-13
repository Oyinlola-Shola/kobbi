<?php

declare(strict_types=1);

namespace App\Constants;

final class UserAccountValidation
{
    public const string UPDATE_FIELDS_REQUIRED = 'Provide at least one field to update.';

    public const string INVALID_ADDRESS_CURSOR = 'The cursor is invalid.';

    public const string EMAIL_ALREADY_REGISTERED = 'This email address is already registered.';

    public const string COUNTRY_CODE_PATTERN = '/^[A-Z]{2}$/';

    public const string LANGUAGE_PATTERN = '/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/';

    public const string CURSOR_TIMESTAMP_FORMAT = 'Y-m-d H:i:s';
}

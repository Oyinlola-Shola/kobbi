<?php

declare(strict_types=1);

namespace App\Constants;

final class UserAccountLimits
{
    public const int DEFAULT_ADDRESS_PAGE_SIZE = 20;

    public const int MAXIMUM_CURSOR_LENGTH = 2048;

    public const int MAXIMUM_NAME_LENGTH = 255;

    public const int MAXIMUM_DEVICE_NAME_LENGTH = 100;

    public const int MAXIMUM_AUTHENTICATOR_LABEL_LENGTH = 100;

    public const int MAXIMUM_ADDRESS_LINE_LENGTH = 255;

    public const int MAXIMUM_EMAIL_LENGTH = 255;

    public const int MAXIMUM_CITY_OR_REGION_LENGTH = 100;

    public const int MAXIMUM_PHONE_NUMBER_LENGTH = 32;

    public const int MAXIMUM_POSTAL_CODE_LENGTH = 20;

    public const int MAXIMUM_LANGUAGE_LENGTH = 35;

    public const int MAXIMUM_DISPLAY_THEME_LENGTH = 16;
}

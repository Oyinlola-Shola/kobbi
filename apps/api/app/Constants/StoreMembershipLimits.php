<?php

declare(strict_types=1);

namespace App\Constants;

final class StoreMembershipLimits
{
    public const int ROLE_NAME_LENGTH = 80;

    public const int DESCRIPTION_LENGTH = 2000;

    public const int EMAIL_LENGTH = 254;

    public const int INVITATION_EXPIRY_HOURS = 48;
}

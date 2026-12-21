<?php

declare(strict_types=1);

namespace App\Constants;

final class StoreMemberInvitationLimits
{
    public const int EXPIRY_HOURS = 72;
    public const int TOKEN_BYTES = 32;
    public const int TOKEN_LENGTH = 64;
    public const int MAXIMUM_EMAIL_LENGTH = 254;
}

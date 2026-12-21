<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StoreMemberInvitationInvalidException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The invitation is invalid, expired, or belongs to another account.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StoreMemberInvitationInvalid;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

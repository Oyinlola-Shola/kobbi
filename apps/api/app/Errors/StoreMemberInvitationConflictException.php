<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StoreMemberInvitationConflictException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('An active store membership or invitation conflicts with this request.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StoreMemberInvitationConflict;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

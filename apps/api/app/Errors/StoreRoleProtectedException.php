<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StoreRoleProtectedException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('System roles and roles assigned to store members cannot be deleted.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StoreRoleProtected;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

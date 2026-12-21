<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StoreOwnerMembershipProtectedException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The store owner membership can only change through an ownership transfer.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StoreOwnerMembershipProtected;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

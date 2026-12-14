<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StoreAccountProvisioningUnresolvedException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The connected account creation outcome is unresolved and requires reconciliation.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StoreAccountProvisioningUnresolved;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

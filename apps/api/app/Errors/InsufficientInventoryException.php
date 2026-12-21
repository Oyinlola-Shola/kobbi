<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class InsufficientInventoryException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Stock cannot be reduced below the reserved quantity.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::InsufficientInventory;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

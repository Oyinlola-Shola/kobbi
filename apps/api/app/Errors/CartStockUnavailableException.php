<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class CartStockUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The requested quantity is unavailable.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::CartStockUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

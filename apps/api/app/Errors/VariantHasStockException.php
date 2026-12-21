<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class VariantHasStockException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('A variant must have zero stock before it can be archived.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::VariantHasStock;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class OrderReceiptUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Receipt confirmation requires a paid order with a recorded delivery.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::OrderReceiptUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

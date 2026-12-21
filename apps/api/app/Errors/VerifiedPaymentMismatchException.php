<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class VerifiedPaymentMismatchException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The verified payment does not match the pending order.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::VerifiedPaymentMismatch;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

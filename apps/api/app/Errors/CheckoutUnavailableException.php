<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class CheckoutUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The cart, stock, currency or delivery option is unavailable for checkout.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::CheckoutUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

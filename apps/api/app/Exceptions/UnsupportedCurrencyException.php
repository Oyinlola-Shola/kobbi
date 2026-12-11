<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class UnsupportedCurrencyException extends KobbiApplicationException
{
    public function __construct(string $currencyCode)
    {
        parent::__construct(sprintf('The currency %s is not supported.', $currencyCode));
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::UnsupportedCurrency;
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}

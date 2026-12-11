<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class MoneyCurrencyMismatchException extends KobbiApplicationException
{
    public function __construct(string $firstCurrencyCode, string $secondCurrencyCode)
    {
        parent::__construct(sprintf(
            'Cannot combine amounts in %s and %s.',
            $firstCurrencyCode,
            $secondCurrencyCode,
        ));
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::MoneyCurrencyMismatch;
    }

    public function httpStatusCode(): int
    {
        return 500;
    }
}

<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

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
        return Response::HTTP_INTERNAL_SERVER_ERROR;
    }
}

<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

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
        return Response::HTTP_UNPROCESSABLE_ENTITY;
    }
}

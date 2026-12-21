<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class AdvertisingEventUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The advertising event is unavailable or conflicts with an existing event.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::AdvertisingEventUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

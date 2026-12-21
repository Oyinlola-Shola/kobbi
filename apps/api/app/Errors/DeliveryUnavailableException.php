<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class DeliveryUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('This order cannot currently be shipped.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::DeliveryUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

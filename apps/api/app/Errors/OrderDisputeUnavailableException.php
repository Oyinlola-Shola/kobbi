<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class OrderDisputeUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('This order cannot accept a new dispute or evidence at this time.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::OrderDisputeUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

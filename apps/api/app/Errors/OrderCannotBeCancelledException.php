<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class OrderCannotBeCancelledException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Only an unpaid order can be cancelled.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::OrderCannotBeCancelled;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class WithdrawalUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Withdrawal is unavailable or exceeds the configured limits or withdrawable balance.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::WithdrawalUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

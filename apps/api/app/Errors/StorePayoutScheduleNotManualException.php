<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StorePayoutScheduleNotManualException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The connected account payout schedule is not confirmed as manual.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StorePayoutScheduleNotManual;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

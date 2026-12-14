<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class StoreAccountConfigurationUnsafeException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The connected account configuration does not satisfy the required payout controls.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::StoreAccountConfigurationUnsafe;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

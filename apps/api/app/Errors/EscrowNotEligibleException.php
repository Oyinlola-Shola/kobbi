<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class EscrowNotEligibleException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Escrow is not eligible for release.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::EscrowNotEligible;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

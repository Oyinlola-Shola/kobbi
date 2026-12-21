<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class LedgerPostingException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The ledger posting is invalid or conflicts with an existing posting.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::LedgerPostingInvalid;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class EmailAddressAlreadyRegisteredException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('This email address is already registered.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::EmailAddressAlreadyRegistered;
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}

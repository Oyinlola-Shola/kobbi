<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class AuthenticatorAlreadyEnabledException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('An authenticator is already enabled for this account.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::AuthenticatorAlreadyEnabled;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class RequestConflictException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The request conflicts with an existing operation.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::RequestConflict;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

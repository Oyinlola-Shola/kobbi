<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class IdempotencyConflictException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The idempotency key was already used for a different request.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::IdempotencyConflict;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

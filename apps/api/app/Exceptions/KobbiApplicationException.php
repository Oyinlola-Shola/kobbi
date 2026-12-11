<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;
use RuntimeException;

abstract class KobbiApplicationException extends RuntimeException
{
    abstract public function applicationErrorCode(): ApplicationErrorCode;

    abstract public function httpStatusCode(): int;

    public function errorDetails(): array
    {
        return [];
    }
}

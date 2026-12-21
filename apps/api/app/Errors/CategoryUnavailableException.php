<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class CategoryUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('One or more categories are unavailable.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::CategoryUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}

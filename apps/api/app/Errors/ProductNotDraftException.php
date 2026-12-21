<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class ProductNotDraftException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Only draft products can be edited.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::ProductNotDraft;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

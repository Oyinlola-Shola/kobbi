<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class ProductImageUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('One or more images are unavailable for this store.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::ProductImageUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}

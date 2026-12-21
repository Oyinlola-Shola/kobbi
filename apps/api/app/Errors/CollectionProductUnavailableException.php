<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class CollectionProductUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('One or more products are unavailable for this store.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::CollectionProductUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 422;
    }
}

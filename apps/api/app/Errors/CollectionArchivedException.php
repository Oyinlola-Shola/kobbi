<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class CollectionArchivedException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('Archived collections cannot be changed.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::CollectionArchived;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

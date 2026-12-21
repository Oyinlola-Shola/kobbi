<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class ProductPublicationRequirementsException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('A product needs a positive price and at least one uploaded image before publication.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::ProductPublicationRequirements;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

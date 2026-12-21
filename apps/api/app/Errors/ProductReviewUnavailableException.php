<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class ProductReviewUnavailableException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('A verified purchase is required and only one review per product is allowed.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::ProductReviewUnavailable;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

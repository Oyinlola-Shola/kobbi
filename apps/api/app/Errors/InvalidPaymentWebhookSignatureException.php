<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;

final class InvalidPaymentWebhookSignatureException extends KobbiApplicationException
{
    public function __construct()
    {
        parent::__construct('The payment webhook signature is invalid.');
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::InvalidPaymentWebhookSignature;
    }

    public function httpStatusCode(): int
    {
        return 401;
    }
}

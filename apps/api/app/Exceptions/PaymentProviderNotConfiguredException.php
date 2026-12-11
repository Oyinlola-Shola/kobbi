<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class PaymentProviderNotConfiguredException extends KobbiApplicationException
{
    public function __construct(string $providerName, string $capabilityName)
    {
        parent::__construct(sprintf(
            'The %s capability of the %s payment provider has not been integrated yet.',
            $capabilityName,
            $providerName,
        ));
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PaymentProviderNotConfigured;
    }

    public function httpStatusCode(): int
    {
        return 503;
    }
}

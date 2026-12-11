<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class PaymentProviderNotConfiguredException extends KobbiApplicationException
{
    public function __construct(string $providerName, string $missingConfigurationName)
    {
        parent::__construct(sprintf(
            'The %s payment provider cannot be used because %s is not configured.',
            $providerName,
            $missingConfigurationName,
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

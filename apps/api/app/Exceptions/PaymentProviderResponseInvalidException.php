<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class PaymentProviderResponseInvalidException extends KobbiApplicationException
{
    public function __construct(string $providerName, string $invalidFieldDescription)
    {
        parent::__construct(sprintf(
            'The %s payment provider returned an invalid response: %s.',
            $providerName,
            $invalidFieldDescription,
        ));
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PaymentProviderResponseInvalid;
    }

    public function httpStatusCode(): int
    {
        return 502;
    }
}

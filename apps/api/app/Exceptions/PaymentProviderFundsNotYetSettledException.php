<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class PaymentProviderFundsNotYetSettledException extends KobbiApplicationException
{
    public function __construct(string $providerName)
    {
        parent::__construct(sprintf(
            'The %s platform balance has not settled enough funds for this transfer yet.',
            $providerName,
        ));
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PaymentProviderFundsNotYetSettled;
    }

    public function httpStatusCode(): int
    {
        return 409;
    }
}

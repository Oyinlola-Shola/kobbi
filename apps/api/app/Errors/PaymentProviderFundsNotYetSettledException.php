<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

final class PaymentProviderFundsNotYetSettledException extends KobbiApplicationException
{
    public function __construct(string $providerName)
    {
        parent::__construct(sprintf(
            'The %s balance has not settled enough funds for this operation yet.',
            $providerName,
        ));
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PaymentProviderFundsNotYetSettled;
    }

    public function httpStatusCode(): int
    {
        return Response::HTTP_CONFLICT;
    }
}

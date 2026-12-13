<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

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
        return Response::HTTP_BAD_GATEWAY;
    }
}

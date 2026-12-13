<?php

declare(strict_types=1);

namespace App\Errors;

use App\Exceptions\KobbiApplicationException;
use Symfony\Component\HttpFoundation\Response;

final class PaymentProviderRequestFailedException extends KobbiApplicationException
{
    public function __construct(
        public readonly string $providerName,
        public readonly string $providerErrorCode,
        public readonly ?int $providerHttpStatusCode,
        string $providerErrorDetail,
    ) {
        parent::__construct(sprintf(
            'The %s payment provider rejected the request (%s): %s',
            $providerName,
            $providerErrorCode,
            $providerErrorDetail,
        ));
    }

    public function hasUncertainOutcome(): bool
    {
        return $this->providerHttpStatusCode === null || $this->providerHttpStatusCode >= Response::HTTP_INTERNAL_SERVER_ERROR;
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PaymentProviderRequestFailed;
    }

    public function httpStatusCode(): int
    {
        return Response::HTTP_BAD_GATEWAY;
    }

    public function errorDetails(): array
    {
        return ['providerErrorCode' => $this->providerErrorCode];
    }
}

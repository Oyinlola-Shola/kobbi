<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Errors\ApplicationErrorCode;

final class PaymentProviderRequestFailedException extends KobbiApplicationException
{
    public const string CONNECTION_FAILED_ERROR_CODE = 'CONNECTION_FAILED';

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
        return $this->providerHttpStatusCode === null || $this->providerHttpStatusCode >= 500;
    }

    public function applicationErrorCode(): ApplicationErrorCode
    {
        return ApplicationErrorCode::PaymentProviderRequestFailed;
    }

    public function httpStatusCode(): int
    {
        return 502;
    }

    public function errorDetails(): array
    {
        return ['providerErrorCode' => $this->providerErrorCode];
    }
}

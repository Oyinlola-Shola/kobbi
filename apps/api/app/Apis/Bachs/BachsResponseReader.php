<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderResponseInvalidException;
use DateTimeImmutable;
use Exception;

final class BachsResponseReader
{
    public function readRequiredString(array $responseData, string $fieldName): string
    {
        $fieldValue = $responseData[$fieldName] ?? null;

        if (! is_string($fieldValue) || $fieldValue === '') {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, "{$fieldName} is missing");
        }

        return $fieldValue;
    }

    public function readOptionalString(array $responseData, string $fieldName): ?string
    {
        $fieldValue = $responseData[$fieldName] ?? null;

        return is_string($fieldValue) && $fieldValue !== '' ? $fieldValue : null;
    }

    public function readOptionalDateTime(array $responseData, string $fieldName): ?DateTimeImmutable
    {
        $fieldValue = $this->readOptionalString($responseData, $fieldName);

        if ($fieldValue === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($fieldValue);
        } catch (Exception) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, "{$fieldName} is not a valid timestamp");
        }
    }

    public function readRequiredDateTime(array $responseData, string $fieldName): DateTimeImmutable
    {
        return $this->readOptionalDateTime($responseData, $fieldName)
            ?? throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, "{$fieldName} is missing");
    }
}

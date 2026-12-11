<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Exceptions\PaymentProviderResponseInvalidException;
use App\Exceptions\UnsupportedCurrencyException;
use App\Types\Money;
use InvalidArgumentException;

final class BachsAmountConverter
{
    private const array MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY = [
        'NGN' => 100,
        'USD' => 100,
    ];

    public function convertMoneyToBachsAmount(Money $amount): string
    {
        $minorUnitsPerMajorUnit = $this->getMinorUnitsPerMajorUnit($amount->currencyCode);

        if ($amount->isNegative()) {
            throw new InvalidArgumentException('Amounts sent to Bachs cannot be negative.');
        }

        return sprintf(
            '%d.%02d',
            intdiv($amount->amountInMinorUnits, $minorUnitsPerMajorUnit),
            $amount->amountInMinorUnits % $minorUnitsPerMajorUnit,
        );
    }

    public function convertBachsAmountToMoney(mixed $bachsAmount, mixed $currencyCode): Money
    {
        if (! is_string($currencyCode) || ! is_string($bachsAmount) || preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $bachsAmount, $amountParts) !== 1) {
            throw new PaymentProviderResponseInvalidException(BachsApiClient::PAYMENT_PROVIDER_NAME, 'amount is not a decimal string');
        }

        $minorUnitsPerMajorUnit = $this->getMinorUnitsPerMajorUnit($currencyCode);
        $fractionalMinorUnits = (int) str_pad($amountParts[2] ?? '', 2, '0');

        return Money::fromMinorUnits((int) $amountParts[1] * $minorUnitsPerMajorUnit + $fractionalMinorUnits, $currencyCode);
    }

    private function getMinorUnitsPerMajorUnit(string $currencyCode): int
    {
        return self::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY[$currencyCode]
            ?? throw new UnsupportedCurrencyException($currencyCode);
    }
}

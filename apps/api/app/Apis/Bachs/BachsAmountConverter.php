<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Errors\UnsupportedCurrencyException;
use App\Types\Money;
use InvalidArgumentException;

final class BachsAmountConverter
{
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
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'amount is not a decimal string');
        }

        $minorUnitsPerMajorUnit = $this->getMinorUnitsPerMajorUnit($currencyCode);
        $fractionalMinorUnits = (int) str_pad($amountParts[2] ?? '', 2, '0');

        $whole = ltrim($amountParts[1], '0');
        $maximumWhole = (string) intdiv(PHP_INT_MAX - $fractionalMinorUnits, $minorUnitsPerMajorUnit);
        if (strlen($whole) > strlen($maximumWhole)
            || (strlen($whole) === strlen($maximumWhole) && strcmp($whole, $maximumWhole) > 0)) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'amount exceeds supported range');
        }

        return Money::fromMinorUnits((int) $whole * $minorUnitsPerMajorUnit + $fractionalMinorUnits, $currencyCode);
    }

    private function getMinorUnitsPerMajorUnit(string $currencyCode): int
    {
        return BachsProtocolConstants::MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY[$currencyCode]
            ?? throw new UnsupportedCurrencyException($currencyCode);
    }
}

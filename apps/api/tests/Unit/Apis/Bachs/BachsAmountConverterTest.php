<?php

declare(strict_types=1);

namespace Tests\Unit\Apis\Bachs;

use App\Apis\Bachs\BachsAmountConverter;
use App\Exceptions\PaymentProviderResponseInvalidException;
use App\Exceptions\UnsupportedCurrencyException;
use App\Types\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BachsAmountConverterTest extends TestCase
{
    public static function minorUnitAndDecimalStringPairs(): array
    {
        return [
            'whole naira' => [7_500_000, 'NGN', '75000.00'],
            'naira with kobo' => [150_050, 'NGN', '1500.50'],
            'single kobo' => [1, 'NGN', '0.01'],
            'zero dollars' => [0, 'USD', '0.00'],
        ];
    }

    #[DataProvider('minorUnitAndDecimalStringPairs')]
    public function test_money_converts_to_and_from_bachs_decimal_strings(int $amountInMinorUnits, string $currencyCode, string $bachsAmount): void
    {
        $bachsAmountConverter = new BachsAmountConverter();
        $money = Money::fromMinorUnits($amountInMinorUnits, $currencyCode);

        $this->assertSame($bachsAmount, $bachsAmountConverter->convertMoneyToBachsAmount($money));
        $this->assertTrue($money->equals($bachsAmountConverter->convertBachsAmountToMoney($bachsAmount, $currencyCode)));
    }

    public function test_short_and_whole_decimal_strings_from_bachs_are_read_exactly(): void
    {
        $bachsAmountConverter = new BachsAmountConverter();

        $this->assertSame(150_050, $bachsAmountConverter->convertBachsAmountToMoney('1500.5', 'NGN')->amountInMinorUnits);
        $this->assertSame(150_000, $bachsAmountConverter->convertBachsAmountToMoney('1500', 'NGN')->amountInMinorUnits);
    }

    public function test_malformed_bachs_amounts_are_rejected(): void
    {
        $bachsAmountConverter = new BachsAmountConverter();

        foreach (['1500.505', '-10.00', '1e3', '', 1500] as $malformedAmount) {
            try {
                $bachsAmountConverter->convertBachsAmountToMoney($malformedAmount, 'NGN');
                $this->fail('Malformed amount was accepted: '.var_export($malformedAmount, true));
            } catch (PaymentProviderResponseInvalidException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_unsupported_currencies_are_rejected(): void
    {
        $bachsAmountConverter = new BachsAmountConverter();

        $this->expectException(UnsupportedCurrencyException::class);
        $bachsAmountConverter->convertMoneyToBachsAmount(Money::fromMinorUnits(100, 'UGX'));
    }

    public function test_negative_amounts_are_never_sent_to_bachs(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BachsAmountConverter())->convertMoneyToBachsAmount(Money::fromMinorUnits(-1, 'NGN'));
    }
}

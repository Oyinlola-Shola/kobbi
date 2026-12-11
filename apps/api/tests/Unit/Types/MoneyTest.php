<?php

declare(strict_types=1);

namespace Tests\Unit\Types;

use App\Exceptions\MoneyCurrencyMismatchException;
use App\Types\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_adding_and_subtracting_amounts_in_the_same_currency_uses_integer_minor_units(): void
    {
        $orderTotal = Money::fromMinorUnits(150_050, 'NGN')
            ->add(Money::fromMinorUnits(49_950, 'NGN'))
            ->subtract(Money::fromMinorUnits(100_000, 'NGN'));

        $this->assertSame(100_000, $orderTotal->amountInMinorUnits);
        $this->assertSame('NGN', $orderTotal->currencyCode);
    }

    public function test_combining_amounts_in_different_currencies_is_rejected(): void
    {
        $this->expectException(MoneyCurrencyMismatchException::class);

        Money::fromMinorUnits(100, 'NGN')->add(Money::fromMinorUnits(100, 'USD'));
    }

    public function test_percentage_in_basis_points_rounds_half_up_to_the_nearest_minor_unit(): void
    {
        $this->assertSame(250, Money::fromMinorUnits(10_000, 'NGN')->calculatePercentageInBasisPoints(250)->amountInMinorUnits);
        $this->assertSame(1, Money::fromMinorUnits(20, 'NGN')->calculatePercentageInBasisPoints(250)->amountInMinorUnits);
        $this->assertSame(0, Money::fromMinorUnits(19, 'NGN')->calculatePercentageInBasisPoints(250)->amountInMinorUnits);
    }

    public function test_percentage_of_a_negative_amount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromMinorUnits(-100, 'NGN')->calculatePercentageInBasisPoints(250);
    }

    public function test_invalid_currency_codes_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromMinorUnits(100, 'naira');
    }

    public function test_comparison_detects_greater_and_negative_amounts(): void
    {
        $withdrawableBalance = Money::fromMinorUnits(5_000, 'NGN');
        $requestedWithdrawal = Money::fromMinorUnits(5_001, 'NGN');

        $this->assertTrue($requestedWithdrawal->isGreaterThan($withdrawableBalance));
        $this->assertTrue($withdrawableBalance->subtract($requestedWithdrawal)->isNegative());
        $this->assertTrue(Money::zero('NGN')->equals(Money::fromMinorUnits(0, 'NGN')));
    }
}

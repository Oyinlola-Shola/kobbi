<?php

declare(strict_types=1);

namespace App\Types;

use App\Exceptions\MoneyCurrencyMismatchException;
use InvalidArgumentException;

final readonly class Money
{
    private const int BASIS_POINTS_IN_ONE_HUNDRED_PERCENT = 10_000;

    private function __construct(
        public int $amountInMinorUnits,
        public string $currencyCode,
    ) {
    }

    public static function fromMinorUnits(int $amountInMinorUnits, string $currencyCode): self
    {
        if (preg_match('/^[A-Z]{3}$/', $currencyCode) !== 1) {
            throw new InvalidArgumentException('Currency code must be an ISO 4217 three-letter uppercase code.');
        }

        return new self($amountInMinorUnits, $currencyCode);
    }

    public static function zero(string $currencyCode): self
    {
        return self::fromMinorUnits(0, $currencyCode);
    }

    public function add(self $otherAmount): self
    {
        $this->assertSameCurrency($otherAmount);

        return new self($this->amountInMinorUnits + $otherAmount->amountInMinorUnits, $this->currencyCode);
    }

    public function subtract(self $otherAmount): self
    {
        $this->assertSameCurrency($otherAmount);

        return new self($this->amountInMinorUnits - $otherAmount->amountInMinorUnits, $this->currencyCode);
    }

    public function calculatePercentageInBasisPoints(int $basisPoints): self
    {
        if ($basisPoints < 0 || $this->isNegative()) {
            throw new InvalidArgumentException('Percentages are calculated only from non-negative amounts and basis points.');
        }

        $roundedAmount = intdiv(
            $this->amountInMinorUnits * $basisPoints + intdiv(self::BASIS_POINTS_IN_ONE_HUNDRED_PERCENT, 2),
            self::BASIS_POINTS_IN_ONE_HUNDRED_PERCENT,
        );

        return new self($roundedAmount, $this->currencyCode);
    }

    public function isNegative(): bool
    {
        return $this->amountInMinorUnits < 0;
    }

    public function isGreaterThan(self $otherAmount): bool
    {
        $this->assertSameCurrency($otherAmount);

        return $this->amountInMinorUnits > $otherAmount->amountInMinorUnits;
    }

    public function equals(self $otherAmount): bool
    {
        return $this->currencyCode === $otherAmount->currencyCode
            && $this->amountInMinorUnits === $otherAmount->amountInMinorUnits;
    }

    private function assertSameCurrency(self $otherAmount): void
    {
        if ($this->currencyCode !== $otherAmount->currencyCode) {
            throw new MoneyCurrencyMismatchException($this->currencyCode, $otherAmount->currencyCode);
        }
    }
}

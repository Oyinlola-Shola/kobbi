<?php

declare(strict_types=1);

namespace App\Configs;

use App\Errors\WithdrawalUnavailableException;
use Illuminate\Contracts\Config\Repository;

final readonly class WithdrawalConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function getExecutionFeeReserve(): int
    {
        if (! (bool) $this->configuration->get('payments.withdrawal_execution_enabled')) {
            return 0;
        }

        return max(0, (int) $this->configuration->get('payments.withdrawal_fee_reserve_minor'));
    }

    public function getLimits(): array
    {
        $limits = [];
        foreach (['withdrawal_maximum_minor', 'withdrawal_daily_maximum_minor'] as $key) {
            $value = $this->configuration->get('payments.'.$key);
            if ((! is_int($value) && ! is_string($value)) || ! ctype_digit((string) $value) || (int) $value <= 0) {
                throw new WithdrawalUnavailableException;
            }
            $limits[] = (int) $value;
        }

        return $limits;
    }
}

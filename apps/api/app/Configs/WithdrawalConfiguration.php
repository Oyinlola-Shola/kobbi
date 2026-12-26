<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class WithdrawalConfiguration
{
    public function __construct(private Repository $config) {}

    public function enabled(): bool
    {
        return $this->config->get('kobbi.withdrawals.enabled') === true
            && $this->maximumRequest() !== null && $this->dailyLimit() !== null && $this->feeReserve() !== null;
    }

    public function maximumRequest(): ?int
    {
        return $this->positive('maximum_request_minor');
    }

    public function dailyLimit(): ?int
    {
        return $this->positive('daily_limit_minor');
    }

    public function feeReserve(): ?int
    {
        return $this->positive('fee_reserve_minor');
    }

    private function positive(string $key): ?int
    {
        $value = $this->config->get('kobbi.withdrawals.'.$key);

        return is_int($value) && $value > 0 ? $value : null;
    }
}

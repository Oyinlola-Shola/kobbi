<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class StoreBillingConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function openingFeeMinor(): int
    {
        return max(0, (int) $this->configuration->get('kobbi.store_billing.opening_fee_minor', 0));
    }
}

<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class StoreBillingConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function subscriptionProduct(): ?string
    {
        $product = $this->configuration->get('kobbi.store_billing.subscription_product');

        return is_string($product) && preg_match('/^prod_[A-Za-z0-9]+$/', $product) === 1 ? $product : null;
    }

    public function subscriptionAmountMinor(): int
    {
        return max(0, (int) $this->configuration->get('kobbi.store_billing.subscription_amount_minor', 0));
    }

    public function subscriptionRequired(): bool
    {
        return (bool) $this->configuration->get('kobbi.store_billing.subscription_required', false);
    }

    public function openingFeeMinor(): int
    {
        return max(0, (int) $this->configuration->get('kobbi.store_billing.opening_fee_minor', 0));
    }
}

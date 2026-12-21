<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;

final readonly class CheckoutConfiguration
{
    public function __construct(private ConfigurationRepository $configurationRepository) {}

    public function unpaidOrderExpiryMinutes(): int
    {
        return max(1, (int) $this->configurationRepository->get('kobbi.checkout.unpaid_order_expiry_minutes'));
    }
}

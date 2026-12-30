<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;

final readonly class EscrowConfiguration
{
    public function __construct(private ConfigurationRepository $configurationRepository)
    {
    }

    public function getMinimumHoldHoursAfterDelivery(): int
    {
        return (int) $this->configurationRepository->get('kobbi.escrow.minimum_hold_hours_after_delivery');
    }
}

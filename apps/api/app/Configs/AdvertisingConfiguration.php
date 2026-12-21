<?php

declare(strict_types=1);

namespace App\Configs;

use App\Enums\AdvertisingObjective;
use Illuminate\Contracts\Config\Repository as ConfigurationRepository;

final readonly class AdvertisingConfiguration
{
    public function __construct(private ConfigurationRepository $configuration) {}

    public function getUnitCost(AdvertisingObjective $objective): int
    {
        $key = $objective === AdvertisingObjective::Awareness ? 'impression_cost_minor' : 'click_cost_minor';

        return max(0, (int) $this->configuration->get('kobbi.advertising.'.$key));
    }
}

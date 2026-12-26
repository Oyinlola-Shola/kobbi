<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class AdvertisingConfiguration
{
    public function __construct(private Repository $config) {}

    public function maximumBudget(): ?int
    {
        return $this->positive('maximum_budget_minor');
    }

    public function price(string $type): ?int
    {
        return $this->positive($type.'_price_minor');
    }

    public function enabled(): bool
    {
        return $this->config->get('kobbi.advertising.enabled') === true && $this->maximumBudget() !== null
            && $this->price('impression') !== null && $this->price('click') !== null;
    }

    private function positive(string $key): ?int
    {
        $value = $this->config->get('kobbi.advertising.'.$key);

        return is_int($value) && $value > 0 ? $value : null;
    }
}

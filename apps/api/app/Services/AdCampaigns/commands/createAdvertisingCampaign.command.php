<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;

final readonly class CreateAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function createAdvertisingCampaign(string $storeId, array $data): array
    {
        return $this->campaigns->createAdvertisingCampaign($storeId, $data);
    }
}

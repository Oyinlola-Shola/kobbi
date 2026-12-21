<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;

final readonly class UpdateAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function updateAdvertisingCampaign(string $storeId, string $campaignId, array $data): array
    {
        return $this->campaigns->updateAdvertisingCampaign($storeId, $campaignId, $data);
    }
}

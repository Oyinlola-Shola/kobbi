<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;

final readonly class FundAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function fundAdvertisingCampaign(string $storeId, string $campaignId): array
    {
        return $this->campaigns->fundAdvertisingCampaign($storeId, $campaignId);
    }
}

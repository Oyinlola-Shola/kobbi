<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Queries;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;

final readonly class GetAdvertisingCampaignsQuery
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function getAdvertisingCampaigns(string $storeId): array
    {
        return $this->campaigns->getAdvertisingCampaigns($storeId);
    }
}

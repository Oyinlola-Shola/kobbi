<?php

declare(strict_types=1);

namespace App\Interfaces;

interface AdvertisingCampaignRepositoryInterface
{
    public function getSponsoredAdvertisingCampaigns(string $placement, ?string $search, ?string $productId): array;

    public function advanceAdvertisingCampaigns(): int;

    public function fundAdvertisingCampaign(string $storeId, string $campaignId): array;

    public function moderateAdvertisingCampaign(string $campaignId, string $actorId, bool $approved, string $reason): array;

    public function createAdvertisingCampaign(string $storeId, array $data): array;

    public function updateAdvertisingCampaign(string $storeId, string $campaignId, array $data): array;

    public function getAdvertisingCampaigns(string $storeId): array;
}

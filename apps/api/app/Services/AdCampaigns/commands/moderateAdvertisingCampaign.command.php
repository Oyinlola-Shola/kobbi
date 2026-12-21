<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;

final readonly class ModerateAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function moderateAdvertisingCampaign(string $campaignId, string $actorId, bool $approved, string $reason): array
    {
        return $this->campaigns->moderateAdvertisingCampaign($campaignId, $actorId, $approved, $reason);
    }
}

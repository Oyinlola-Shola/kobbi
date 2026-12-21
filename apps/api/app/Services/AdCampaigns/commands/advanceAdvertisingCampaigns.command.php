<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;

final readonly class AdvanceAdvertisingCampaignsCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function advanceAdvertisingCampaigns(): int
    {
        return $this->campaigns->advanceAdvertisingCampaigns();
    }
}

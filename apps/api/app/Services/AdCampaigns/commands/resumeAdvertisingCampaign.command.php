<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;

final readonly class ResumeAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $campaigns) {}

    public function resumeAdvertisingCampaign(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        return $this->campaigns->resume($actor, $storeId, $id);
    }
}

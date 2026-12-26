<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;

final readonly class PauseAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository) {}

    public function pauseAdvertisingCampaign(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        return $this->repository->pause($actor, $storeId, $id);
    }
}

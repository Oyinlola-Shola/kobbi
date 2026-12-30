<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Enums\AdvertisingCampaignStatus;
use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;

final readonly class ModerateAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository) {}

    public function moderateAdvertisingCampaign(User $actor, string $id, AdvertisingCampaignStatus $status, string $reason): AdvertisingCampaign
    {
        return $this->repository->moderate($actor, $id, $status, $reason);
    }
}

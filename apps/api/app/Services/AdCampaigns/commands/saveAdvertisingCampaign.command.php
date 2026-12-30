<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Commands;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;

final readonly class SaveAdvertisingCampaignCommand
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository) {}

    public function saveAdvertisingCampaign(User $actor, string $storeId, ?string $id, array $input): AdvertisingCampaign
    {
        return $this->repository->save($actor, $storeId, $id, $input);
    }
}

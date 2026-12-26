<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Queries;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;

final readonly class GetStoreAdvertisingCampaignQuery
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository) {}

    public function getStoreAdvertisingCampaign(User $actor, string $storeId, string $id): AdvertisingCampaign
    {
        return $this->repository->getStore($actor, $storeId, $id);
    }
}

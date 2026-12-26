<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Queries;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreAdvertisingCampaignsQuery
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository) {}

    public function listStoreAdvertisingCampaigns(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        return $this->repository->listStore($actor, $storeId, $perPage);
    }
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\AdvertisingCampaignStatus;
use App\Models\AdvertisingCampaign;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface AdvertisingCampaignRepositoryInterface
{
    public function listStore(User $actor, string $storeId, int $perPage): CursorPaginator;

    public function getStore(User $actor, string $storeId, string $id): AdvertisingCampaign;

    public function save(User $actor, string $storeId, ?string $id, array $input): AdvertisingCampaign;

    public function pause(User $actor, string $storeId, string $id): AdvertisingCampaign;

    public function resume(User $actor, string $storeId, string $id): AdvertisingCampaign;

    public function moderationQueue(User $actor, int $perPage): CursorPaginator;

    public function moderate(User $actor, string $id, AdvertisingCampaignStatus $status, string $reason): AdvertisingCampaign;
}

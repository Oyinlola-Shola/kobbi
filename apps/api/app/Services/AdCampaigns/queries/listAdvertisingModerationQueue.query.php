<?php

declare(strict_types=1);

namespace App\Services\AdCampaigns\Queries;

use App\Interfaces\AdvertisingCampaignRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListAdvertisingModerationQueueQuery
{
    public function __construct(private AdvertisingCampaignRepositoryInterface $repository) {}

    public function listAdvertisingModerationQueue(User $actor, int $perPage): CursorPaginator
    {
        return $this->repository->moderationQueue($actor, $perPage);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Queries;

use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Models\User;

final readonly class GetStoreSubscriptionQuery
{
    public function __construct(private StoreSubscriptionRepositoryInterface $subscriptions) {}

    public function getStoreSubscription(User $owner, string $storeId): ?object
    {
        return $this->subscriptions->owned($owner, $storeId);
    }
}

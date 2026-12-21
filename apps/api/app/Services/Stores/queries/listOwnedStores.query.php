<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListOwnedStoresQuery
{
    public function __construct(private StoreRepositoryInterface $storeRepository)
    {
    }

    public function listOwnedStores(User $owner): Collection
    {
        return $this->storeRepository->listActiveOwnerStores($owner);
    }
}

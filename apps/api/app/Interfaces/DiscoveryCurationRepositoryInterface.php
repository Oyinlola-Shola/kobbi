<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface DiscoveryCurationRepositoryInterface
{
    public function listPublishedCollections(): Collection;

    public function listRankedStores(): Collection;

    public function listStoreProductIds(array $storeIds): Collection;
}

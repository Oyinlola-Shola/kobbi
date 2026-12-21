<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;

final readonly class GetMarketplaceStoreQuery
{
    public function __construct(private StoreRepositoryInterface $stores) {}

    public function getMarketplaceStore(string $slug): Store
    {
        return $this->stores->getMarketplaceStore($slug);
    }
}

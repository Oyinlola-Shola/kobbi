<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Interfaces\StoreRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetMarketplaceStoresQuery
{
    public function __construct(private StoreRepositoryInterface $stores) {}

    public function getMarketplaceStores(): LengthAwarePaginator
    {
        return $this->stores->getMarketplaceStores();
    }
}

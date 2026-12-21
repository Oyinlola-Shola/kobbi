<?php

declare(strict_types=1);

namespace App\Services\Collections\Queries;

use App\Interfaces\StoreCollectionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetMarketplaceCollectionsQuery
{
    public function __construct(private StoreCollectionRepositoryInterface $collections) {}

    public function getMarketplaceCollections(): LengthAwarePaginator
    {
        return $this->collections->getMarketplaceCollections();
    }
}

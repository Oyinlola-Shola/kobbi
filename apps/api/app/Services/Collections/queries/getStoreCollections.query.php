<?php

declare(strict_types=1);

namespace App\Services\Collections\Queries;

use App\Interfaces\StoreCollectionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetStoreCollectionsQuery
{
    public function __construct(private StoreCollectionRepositoryInterface $collections) {}

    public function getStoreCollections(string $storeId): LengthAwarePaginator
    {
        return $this->collections->getStoreCollections($storeId);
    }
}

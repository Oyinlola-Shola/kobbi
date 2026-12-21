<?php

declare(strict_types=1);

namespace App\Services\Collections\Queries;

use App\Interfaces\StoreCollectionRepositoryInterface;

final readonly class GetMarketplaceCollectionQuery
{
    public function __construct(private StoreCollectionRepositoryInterface $collections) {}

    public function getMarketplaceCollection(string $storeSlug, string $slug): object
    {
        return $this->collections->getMarketplaceCollection($storeSlug, $slug);
    }
}

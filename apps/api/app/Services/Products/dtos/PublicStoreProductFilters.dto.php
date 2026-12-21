<?php

declare(strict_types=1);

namespace App\Services\Products\Dtos;

use App\Enums\StoreProductSortOrder;

final readonly class PublicStoreProductFilters
{
    public function __construct(
        public ?string $collectionSlug,
        public bool $isOnSaleOnly,
        public bool $isInStockOnly,
        public ?int $maximumPriceMinor,
        public StoreProductSortOrder $sortOrder,
    ) {
    }
}

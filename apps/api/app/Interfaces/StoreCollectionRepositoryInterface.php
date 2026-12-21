<?php

declare(strict_types=1);

namespace App\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StoreCollectionRepositoryInterface
{
    public function getMarketplaceCollections(): LengthAwarePaginator;

    public function getMarketplaceCollection(string $storeSlug, string $slug): object;

    public function getStoreCollections(string $storeId): LengthAwarePaginator;

    public function createStoreCollection(string $storeId, string $name): array;

    public function updateStoreCollection(string $storeId, string $collectionId, string $name, bool $published, array $productIds): array;

    public function archiveStoreCollection(string $storeId, string $collectionId): void;
}

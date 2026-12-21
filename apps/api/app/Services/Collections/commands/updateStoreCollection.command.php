<?php

declare(strict_types=1);

namespace App\Services\Collections\Commands;

use App\Interfaces\StoreCollectionRepositoryInterface;

final readonly class UpdateStoreCollectionCommand
{
    public function __construct(private StoreCollectionRepositoryInterface $collections) {}

    public function updateStoreCollection(string $storeId, string $id, string $name, bool $published, array $productIds): array
    {
        return $this->collections->updateStoreCollection($storeId, $id, $name, $published, $productIds);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Collections\Commands;

use App\Interfaces\StoreCollectionRepositoryInterface;

final readonly class CreateStoreCollectionCommand
{
    public function __construct(private StoreCollectionRepositoryInterface $collections) {}

    public function createStoreCollection(string $storeId, string $name): array
    {
        return $this->collections->createStoreCollection($storeId, $name);
    }
}

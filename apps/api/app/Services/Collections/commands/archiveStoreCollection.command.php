<?php

declare(strict_types=1);

namespace App\Services\Collections\Commands;

use App\Interfaces\StoreCollectionRepositoryInterface;

final readonly class ArchiveStoreCollectionCommand
{
    public function __construct(private StoreCollectionRepositoryInterface $collections) {}

    public function archiveStoreCollection(string $storeId, string $id): void
    {
        $this->collections->archiveStoreCollection($storeId, $id);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Collections\Commands;

use App\Interfaces\CollectionRepositoryInterface;
use App\Models\Collection;
use App\Models\User;
use App\Services\Collections\Dtos\StoreCollectionData;

final readonly class CreateStoreCollectionCommand
{
    public function __construct(private CollectionRepositoryInterface $collectionRepository)
    {
    }

    public function createStoreCollection(User $user, string $storeId, StoreCollectionData $data): Collection
    {
        return $this->collectionRepository->createStoreCollection($user, $storeId, $data);
    }
}

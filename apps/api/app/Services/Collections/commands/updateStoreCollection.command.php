<?php

declare(strict_types=1);

namespace App\Services\Collections\Commands;

use App\Interfaces\CollectionRepositoryInterface;
use App\Models\Collection;
use App\Models\User;
use App\Services\Collections\Dtos\StoreCollectionData;

final readonly class UpdateStoreCollectionCommand
{
    public function __construct(private CollectionRepositoryInterface $collectionRepository)
    {
    }

    public function updateStoreCollection(User $user, string $storeId, string $collectionId, StoreCollectionData $data): Collection
    {
        return $this->collectionRepository->updateStoreCollection($user, $storeId, $collectionId, $data);
    }
}

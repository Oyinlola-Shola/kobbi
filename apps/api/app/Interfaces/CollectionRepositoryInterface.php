<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Collection;
use App\Models\User;
use App\Enums\CollectionStatus;
use App\Services\Collections\Dtos\StoreCollectionData;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

interface CollectionRepositoryInterface
{
    public function listStoreCollections(User $user, string $storeId): EloquentCollection;

    public function createStoreCollection(User $user, string $storeId, StoreCollectionData $data): Collection;

    public function updateStoreCollection(User $user, string $storeId, string $collectionId, StoreCollectionData $data): Collection;

    public function changeStoreCollectionStatus(User $user, string $storeId, string $collectionId, CollectionStatus $status): Collection;
}

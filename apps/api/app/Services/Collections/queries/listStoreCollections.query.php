<?php

declare(strict_types=1);

namespace App\Services\Collections\Queries;

use App\Interfaces\CollectionRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListStoreCollectionsQuery
{
    public function __construct(private CollectionRepositoryInterface $collectionRepository)
    {
    }

    public function listStoreCollections(User $user, string $storeId): Collection
    {
        return $this->collectionRepository->listStoreCollections($user, $storeId);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Collections\Commands;

use App\Enums\CollectionStatus;
use App\Interfaces\CollectionRepositoryInterface;
use App\Models\Collection;
use App\Models\User;

final readonly class PublishStoreCollectionCommand
{
    public function __construct(private CollectionRepositoryInterface $collectionRepository)
    {
    }

    public function publishStoreCollection(User $user, string $storeId, string $collectionId): Collection
    {
        return $this->collectionRepository->changeStoreCollectionStatus(
            $user, $storeId, $collectionId, CollectionStatus::Published,
        );
    }
}

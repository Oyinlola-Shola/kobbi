<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\Dtos\CreateStoreData;

final readonly class CreateStoreCommand
{
    public function __construct(private StoreRepositoryInterface $storeRepository)
    {
    }

    public function createStore(User $owner, CreateStoreData $createStoreData): Store
    {
        return $this->storeRepository->createStoreApplication($owner, $createStoreData);
    }
}

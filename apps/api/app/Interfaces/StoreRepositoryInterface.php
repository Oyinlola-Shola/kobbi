<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Store;
use App\Models\User;
use App\Services\Stores\Dtos\CreateStoreData;
use Illuminate\Database\Eloquent\Collection;

interface StoreRepositoryInterface
{
    public function createStoreApplication(User $owner, CreateStoreData $createStoreData): Store;

    public function listActiveOwnerStores(User $owner): Collection;
}

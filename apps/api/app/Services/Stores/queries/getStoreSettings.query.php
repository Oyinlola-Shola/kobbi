<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;
use App\Models\Store;

final readonly class GetStoreSettingsQuery
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function getStoreSettings(User $user, string $storeId): Store
    {
        return $this->repository->settings($user, $storeId);
    }
}

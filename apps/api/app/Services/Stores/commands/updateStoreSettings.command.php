<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;
use App\Models\Store;

final readonly class UpdateStoreSettingsCommand
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function updateStoreSettings(User $user, string $storeId, array $settings): Store
    {
        return $this->repository->updateSettings($user, $storeId, $settings);
    }
}

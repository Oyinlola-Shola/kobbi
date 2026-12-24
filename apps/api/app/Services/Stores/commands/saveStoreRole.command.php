<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;
use App\Models\StoreRole;

final readonly class SaveStoreRoleCommand
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function saveStoreRole(User $user, string $storeId, ?string $roleId, string $name, array $permissions): StoreRole
    {
        return $this->repository->saveRole($user, $storeId, $roleId, $name, $permissions);
    }
}

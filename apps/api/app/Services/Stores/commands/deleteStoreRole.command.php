<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;

final readonly class DeleteStoreRoleCommand
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function deleteStoreRole(User $user, string $storeId, string $roleId): void
    {
        $this->repository->deleteRole($user, $storeId, $roleId);
    }
}

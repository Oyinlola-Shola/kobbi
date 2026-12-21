<?php

declare(strict_types=1);

namespace App\Services\StoreRoles\Commands;

use App\Interfaces\StoreRoleRepositoryInterface;

final readonly class DeleteStoreRoleCommand
{
    public function __construct(private StoreRoleRepositoryInterface $roles) {}

    public function deleteStoreRole(string $storeId, string $role): void
    {
        $this->roles->deleteCustomStoreRole($storeId, $role);
    }
}

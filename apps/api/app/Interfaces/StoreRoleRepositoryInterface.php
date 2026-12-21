<?php

declare(strict_types=1);

namespace App\Interfaces;

interface StoreRoleRepositoryInterface
{
    public function createCustomStoreRole(string $storeId, string $name, array $permissions): array;

    public function updateCustomStoreRole(string $storeId, string $roleName, string $name, array $permissions): array;

    public function deleteCustomStoreRole(string $storeId, string $roleName): void;

    public function getStoreRoles(string $storeId): array;
}

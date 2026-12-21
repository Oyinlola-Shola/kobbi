<?php

declare(strict_types=1);

namespace App\Services\StoreRoles\Queries;

use App\Interfaces\StoreRoleRepositoryInterface;

final readonly class GetStoreRolesQuery
{
    public function __construct(private StoreRoleRepositoryInterface $roles) {}

    public function getStoreRoles(string $storeId): array
    {
        return $this->roles->getStoreRoles($storeId);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\StoreRoles\Commands;

use App\Interfaces\StoreMemberRepositoryInterface;
use App\Interfaces\StoreRoleRepositoryInterface;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final readonly class UpdateStoreRoleCommand
{
    public function __construct(
        private StoreRoleRepositoryInterface $roles,
        private StoreMemberRepositoryInterface $members,
    ) {}

    public function updateStoreRole(string $storeId, string $role, User $actor, string $name, array $permissions): array
    {
        if (! $this->members->canGrantStorePermissions($storeId, $actor, $permissions)) {
            throw new AccessDeniedHttpException;
        }

        return $this->roles->updateCustomStoreRole($storeId, $role, $name, $permissions);
    }
}

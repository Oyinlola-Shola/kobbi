<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StorePermission;
use App\Interfaces\StoreMemberRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\StoreMembers\Queries\CanAssignStoreMemberRoleQuery;
use App\Services\StoreMembers\Queries\VerifyStoreMemberHasPermissionQuery;

final readonly class StorePolicy
{
    public function __construct(
        private VerifyStoreMemberHasPermissionQuery $permissions,
        private CanAssignStoreMemberRoleQuery $assignableRoles,
        private StoreMemberRepositoryInterface $members,
    ) {}

    public function hasPermission(User $user, Store $store, StorePermission $permission): bool
    {
        return $this->permissions->verifyStoreMemberHasPermission($store->id, $user, $permission);
    }

    public function assignMemberRole(User $user, Store $store, string $role): bool
    {
        return $this->hasPermission($user, $store, StorePermission::MembersManage)
            && $this->assignableRoles->canAssignStoreMemberRole($store->id, $user, $role);
    }

    public function manageAppearance(User $user, Store $store): bool
    {
        return $this->members->isActiveStoreOwner($store->id, $user);
    }
}

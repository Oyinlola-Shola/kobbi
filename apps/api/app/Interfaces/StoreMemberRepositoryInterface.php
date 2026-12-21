<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\StorePermission;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface StoreMemberRepositoryInterface
{
    public function verifyStoreMemberHasPermission(string $storeId, User $user, StorePermission $permission): bool;

    public function getStoreMembers(string $storeId): Collection;

    public function canAssignStoreMemberRole(string $storeId, User $actor, string $role): bool;

    public function canGrantStorePermissions(string $storeId, User $actor, array $permissions): bool;

    public function isActiveStoreOwner(string $storeId, User $user): bool;

    public function changeStoreMemberRole(string $storeId, string $memberId, string $role): StoreMember;

    public function removeStoreMember(string $storeId, string $memberId): void;
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePermission;
use App\Errors\StoreOwnerMembershipProtectedException;
use App\Interfaces\StoreMemberRepositoryInterface;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentStoreMemberRepository implements StoreMemberRepositoryInterface
{
    public function verifyStoreMemberHasPermission(string $storeId, User $user, StorePermission $permission): bool
    {
        return DB::table('store_members')
            ->join('store_roles', static function ($join): void {
                $join->on('store_roles.store_id', '=', 'store_members.store_id')
                    ->on('store_roles.name', '=', 'store_members.role');
            })
            ->join('store_role_permissions', 'store_role_permissions.store_role_id', '=', 'store_roles.id')
            ->join('store_permissions', 'store_permissions.id', '=', 'store_role_permissions.store_permission_id')
            ->where('store_members.store_id', $storeId)
            ->where('store_members.user_id', $user->id)
            ->where('store_members.status', StoreMemberStatus::Active->value)
            ->where('store_permissions.code', $permission->value)
            ->exists();
    }

    public function getStoreMembers(string $storeId): Collection
    {
        return StoreMember::query()->with('user')->where('store_id', $storeId)
            ->orderBy('created_at')->orderBy('id')->get();
    }

    public function canAssignStoreMemberRole(string $storeId, User $actor, string $role): bool
    {
        if ($role === StoreMemberRole::Owner->value) {
            return false;
        }

        $roleId = DB::table('store_roles')->where('store_id', $storeId)->where('name', $role)->value('id');
        if ($roleId === null) {
            return false;
        }

        $actorPermissions = $this->getMemberPermissionCodes($storeId, $actor);
        $rolePermissions = DB::table('store_role_permissions')
            ->join('store_permissions', 'store_permissions.id', '=', 'store_role_permissions.store_permission_id')
            ->where('store_role_permissions.store_role_id', $roleId)->pluck('store_permissions.code')->all();

        return $rolePermissions !== [] && array_diff($rolePermissions, $actorPermissions) === [];
    }

    public function canGrantStorePermissions(string $storeId, User $actor, array $permissions): bool
    {
        return array_diff($permissions, $this->getMemberPermissionCodes($storeId, $actor)) === [];
    }

    public function isActiveStoreOwner(string $storeId, User $user): bool
    {
        return DB::table('stores')->join('store_members', 'store_members.store_id', '=', 'stores.id')
            ->where('stores.id', $storeId)->where('stores.owner_user_id', $user->id)
            ->where('store_members.user_id', $user->id)->where('store_members.role', StoreMemberRole::Owner->value)
            ->where('store_members.status', StoreMemberStatus::Active->value)->exists();
    }

    public function changeStoreMemberRole(string $storeId, string $memberId, string $role): StoreMember
    {
        return DB::transaction(function () use ($storeId, $memberId, $role): StoreMember {
            $member = $this->findStoreMemberForUpdate($storeId, $memberId);
            $this->ensureMemberIsNotOwner($member);
            $member->role = $role;
            $member->save();

            return $member->load('user');
        });
    }

    public function removeStoreMember(string $storeId, string $memberId): void
    {
        DB::transaction(function () use ($storeId, $memberId): void {
            $member = $this->findStoreMemberForUpdate($storeId, $memberId);
            $this->ensureMemberIsNotOwner($member);
            $member->status = StoreMemberStatus::Inactive;
            $member->save();
        });
    }

    private function getMemberPermissionCodes(string $storeId, User $member): array
    {
        return DB::table('store_members')
            ->join('store_roles', static function ($join): void {
                $join->on('store_roles.store_id', '=', 'store_members.store_id')
                    ->on('store_roles.name', '=', 'store_members.role');
            })
            ->join('store_role_permissions', 'store_role_permissions.store_role_id', '=', 'store_roles.id')
            ->join('store_permissions', 'store_permissions.id', '=', 'store_role_permissions.store_permission_id')
            ->where('store_members.store_id', $storeId)->where('store_members.user_id', $member->id)
            ->where('store_members.status', StoreMemberStatus::Active->value)
            ->pluck('store_permissions.code')->all();
    }

    private function findStoreMemberForUpdate(string $storeId, string $memberId): StoreMember
    {
        return StoreMember::query()->where('store_id', $storeId)->whereKey($memberId)->lockForUpdate()->firstOrFail();
    }

    private function ensureMemberIsNotOwner(StoreMember $member): void
    {
        if ($member->role === StoreMemberRole::Owner->value) {
            throw new StoreOwnerMembershipProtectedException;
        }
    }
}

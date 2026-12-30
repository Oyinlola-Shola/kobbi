<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\StoreMembershipLimits;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePermission;
use App\Errors\StorePermissionRequiredException;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\Store;
use App\Models\StoreInvitation;
use App\Models\StoreMember;
use App\Models\StoreRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class EloquentStoreManagementRepository implements StoreManagementRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function settings(User $user, string $storeId): Store
    {
        return $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::SettingsManage);
    }

    public function updateSettings(User $user, string $storeId, array $settings): Store
    {
        return DB::transaction(function () use ($user, $storeId, $settings): Store {
            $store = $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::SettingsManage, true);
            $store->fill(array_intersect_key($settings, array_flip(['name', 'description', 'support_email', 'timezone'])))->save();

            return $store->refresh();
        });
    }

    public function roles(User $user, string $storeId): Collection
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::RolesManage);

        return StoreRole::query()->where('store_id', $storeId)->orderBy('name')->get();
    }

    public function saveRole(User $user, string $storeId, ?string $roleId, string $name, array $permissions): StoreRole
    {
        return DB::transaction(function () use ($user, $storeId, $roleId, $name, $permissions): StoreRole {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::RolesManage, true);
            $this->verifyDelegation($user, $storeId, $permissions);
            $duplicate = StoreRole::query()->where('store_id', $storeId)->where('name', $name)
                ->when($roleId !== null, fn ($query) => $query->where('id', '!=', $roleId))->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['name' => 'This role name is already in use.']);
            }
            $role = $roleId === null ? new StoreRole(['store_id' => $storeId])
                : StoreRole::query()->where('store_id', $storeId)->whereKey($roleId)->firstOrFail();
            if ($role->exists) {
                $this->verifyDelegation($user, $storeId, $role->permissions);
            }
            $role->fill(['name' => $name, 'permissions' => array_values(array_unique($permissions))])->save();

            return $role;
        });
    }

    public function deleteRole(User $user, string $storeId, string $roleId): void
    {
        DB::transaction(function () use ($user, $storeId, $roleId): void {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::RolesManage, true);
            $role = $this->assignableRole($user, $storeId, $roleId);
            if (StoreMember::query()->where('store_id', $storeId)->where('store_role_id', $roleId)->exists()
                || StoreInvitation::query()->where('store_id', $storeId)->where('store_role_id', $roleId)->exists()) {
                throw new RequestConflictException();
            }
            $role->delete();
        });
    }

    public function members(User $user, string $storeId): Collection
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::MembersManage);

        return StoreMember::query()->where('store_id', $storeId)->where('status', StoreMemberStatus::Active)
            ->orderBy('id')->get();
    }

    public function invite(User $user, string $storeId, string $roleId, string $email): array
    {
        return DB::transaction(function () use ($user, $storeId, $roleId, $email): array {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::MembersManage, true);
            $role = $this->assignableRole($user, $storeId, $roleId);
            $email = mb_strtolower(trim($email));
            $token = Str::random(64);
            $invitation = StoreInvitation::query()->create([
                'store_id' => $storeId, 'store_role_id' => $role->id, 'email' => $email,
                'token_hash' => hash('sha256', $token), 'invited_by' => $user->id,
                'expires_at' => now()->addHours(StoreMembershipLimits::INVITATION_EXPIRY_HOURS),
            ]);

            return [$invitation, $token];
        });
    }

    public function accept(User $user, string $token, ?string $storeId = null): StoreMember
    {
        return DB::transaction(function () use ($user, $token, $storeId): StoreMember {
            $invitation = StoreInvitation::query()->where('token_hash', hash('sha256', $token))
                ->when($storeId !== null, fn ($query) => $query->where('store_id', $storeId))->firstOrFail();
            Store::query()->whereKey($invitation->store_id)->lockForUpdate()->firstOrFail();
            $invitation->refresh();
            if ($user->email_verified_at === null || mb_strtolower($user->email) !== $invitation->email
                || $invitation->accepted_at !== null || $invitation->expires_at->isPast()) {
                throw ValidationException::withMessages(['token' => 'This invitation is unavailable.']);
            }
            $member = StoreMember::query()->firstOrNew(['store_id' => $invitation->store_id, 'user_id' => $user->id]);
            if ($member->exists && $member->status === StoreMemberStatus::Active) {
                throw ValidationException::withMessages(['token' => 'You are already an active member.']);
            }
            $member->fill(['role' => StoreMemberRole::Manager, 'status' => StoreMemberStatus::Active,
                'store_role_id' => $invitation->store_role_id])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $member;
        });
    }

    public function changeMember(User $user, string $storeId, string $memberId, ?string $roleId): StoreMember
    {
        return DB::transaction(function () use ($user, $storeId, $memberId, $roleId): StoreMember {
            $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::MembersManage, true);
            $member = StoreMember::query()->where('store_id', $storeId)->whereKey($memberId)->lockForUpdate()->firstOrFail();
            if ($member->role === StoreMemberRole::Owner) {
                throw new StorePermissionRequiredException(StorePermission::MembersManage);
            }
            if ($member->store_role_id !== null) {
                $this->assignableRole($user, $storeId, $member->store_role_id);
            }
            if ($roleId === null) {
                $member->fill(['status' => StoreMemberStatus::Inactive])->save();
            } else {
                $this->assignableRole($user, $storeId, $roleId);
                $member->fill(['store_role_id' => $roleId])->save();
            }

            return $member;
        });
    }

    private function assignableRole(User $user, string $storeId, string $roleId): StoreRole
    {
        $role = StoreRole::query()->where('store_id', $storeId)->whereKey($roleId)->firstOrFail();
        $this->verifyDelegation($user, $storeId, $role->permissions);

        return $role;
    }

    private function verifyDelegation(User $user, string $storeId, array $permissions): void
    {
        $available = $this->access->permissions($user, $storeId);
        foreach ($permissions as $permission) {
            if (! in_array($permission, $available, true)) {
                throw new StorePermissionRequiredException(StorePermission::RolesManage);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Enums\StorePermission;
use App\Errors\StorePermissionRequiredException;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Models\Store;
use App\Models\StoreMember;
use App\Models\StoreRole;
use App\Models\User;

final readonly class EloquentStoreAccessRepository implements StoreAccessRepositoryInterface
{
    public function __construct(private PlatformRestrictionRepositoryInterface $restrictions) {}
    public function verifyStoreMemberHasPermission(User $user, string $storeId, StorePermission $permission, bool $lock = false): Store
    {
        $store = Store::query()->whereKey($storeId)->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        if ($this->restrictions->isStoreRestricted($storeId)) {
            throw (new ModelNotFoundException())->setModel(Store::class, [$storeId]);
        }
        $member = $this->member($user, $storeId);
        if (! in_array($permission->value, $this->memberPermissions($store, $member), true)) {
            throw new StorePermissionRequiredException($permission);
        }

        return $store;
    }

    public function permissions(User $user, string $storeId): array
    {
        $store = Store::query()->whereKey($storeId)->firstOrFail();

        if ($this->restrictions->isStoreRestricted($storeId)) {
            throw (new ModelNotFoundException())->setModel(Store::class, [$storeId]);
        }

        return $this->memberPermissions($store, $this->member($user, $storeId));
    }

    private function member(User $user, string $storeId): StoreMember
    {
        return StoreMember::query()->where('store_id', $storeId)->where('user_id', $user->id)
            ->where('status', StoreMemberStatus::Active->value)->firstOrFail();
    }

    private function memberPermissions(Store $store, StoreMember $member): array
    {
        if ($member->role === StoreMemberRole::Owner && $store->owner_user_id === $member->user_id) {
            return array_column(StorePermission::cases(), 'value');
        }
        if ($member->store_role_id === null) {
            return [];
        }

        return StoreRole::query()->where('store_id', $store->id)->whereKey($member->store_role_id)->firstOrFail()->permissions;
    }
}

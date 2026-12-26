<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PlatformPermission;
use App\Enums\PlatformRole;
use App\Enums\RestrictionAction;
use App\Enums\RestrictionTarget;
use App\Errors\PlatformPermissionRequiredException;
use App\Errors\RequestConflictException;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use App\Models\PlatformAdminAuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentPlatformRestrictionRepository implements PlatformRestrictionRepositoryInterface
{
    public function __construct(private PlatformAccessRepositoryInterface $permissions) {}

    public function isUserRestricted(string $userId): bool
    {
        return $this->active('user_id', $userId)->exists();
    }

    public function isStoreRestricted(string $storeId): bool
    {
        return $this->active('store_id', $storeId)->exists();
    }

    public function apply(User $actor, RestrictionTarget $target, string $targetId, RestrictionAction $action, string $reason): array
    {
        return DB::transaction(function () use ($actor, $target, $targetId, $action, $reason): array {
            $permission = $target === RestrictionTarget::User ? PlatformPermission::UsersRestrict : PlatformPermission::StoresRestrict;
            $currentActor = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if (! $this->permissions->hasPermission($currentActor, $permission)) {
                throw new PlatformPermissionRequiredException($permission->value);
            }
            if ($target === RestrictionTarget::User) {
                $subject = User::query()->whereKey($targetId)->lockForUpdate()->firstOrFail();
                if ($subject->id === $actor->id || $subject->platform_role !== null) {
                    throw new RequestConflictException();
                }
            } else {
                Store::query()->whereKey($targetId)->lockForUpdate()->firstOrFail();
            }
            $column = $target === RestrictionTarget::User ? 'user_id' : 'store_id';
            $existing = $this->active($column, $targetId)->first();
            if (($action === RestrictionAction::Restrict) === ($existing !== null)) {
                throw new RequestConflictException();
            }
            if ($action === RestrictionAction::Restrict) {
                DB::table('platform_restrictions')->insert(['id' => (string) Str::uuid(), $column => $targetId,
                    'actor_user_id' => $actor->id, 'reason' => $reason, 'created_at' => now()]);
                if ($target === RestrictionTarget::User) {
                    DB::table('authentication_sessions')->where('user_id', $targetId)->delete();
                    DB::table('personal_access_tokens')->where('tokenable_type', (new User())->getMorphClass())
                        ->where('tokenable_id', $targetId)->delete();
                }
            } else {
                DB::table('platform_restrictions')->where('id', $existing->id)->update(['lifted_at' => now()]);
            }
            PlatformAdminAuditLog::query()->create(['actor_user_id' => $actor->id,
                'subject_user_id' => $target === RestrictionTarget::User ? $targetId : null,
                'action' => 'platform.'.$target->value.'.'.$action->value.':'.$targetId, 'reason' => $reason, 'created_at' => now()]);

            return ['targetId' => $targetId, 'target' => $target->value, 'restricted' => $action === RestrictionAction::Restrict];
        });
    }

    private function active(string $column, string $id)
    {
        return DB::table('platform_restrictions')->where($column, $id)->whereNull('lifted_at');
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Enums\PlatformPermission;
use App\Enums\PlatformRole;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\PlatformAdminAuditLog;
use App\Models\PlatformUserPermission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EloquentPlatformAccessRepository implements PlatformAccessRepositoryInterface
{
    public function hasPermission(User $user, PlatformPermission $permission): bool
    {
        if ($user->platform_role === PlatformRole::Superadmin) {
            return true;
        }
        return $user->platform_role === PlatformRole::Admin
            && PlatformUserPermission::query()->where('user_id', $user->id)->where('permission', $permission->value)->exists();
    }

    public function provisionInitialSuperadmin(string $email, string $reason): User
    {
        return DB::transaction(function () use ($email, $reason): User {
            $this->lockPlatformAccess();
            if (User::query()->where('platform_role', PlatformRole::Superadmin->value)->exists()) {
                throw ValidationException::withMessages(['email' => ValidationErrorMessage::INITIAL_SUPERADMIN_PROVISIONING_HAS_ALREADY_BEEN_COMPLETED]);
            }
            $user = User::query()->where('email', mb_strtolower(trim($email)))->lockForUpdate()->firstOrFail();
            if ($user->email_verified_at === null || $user->platform_role !== null) {
                throw ValidationException::withMessages(['email' => ValidationErrorMessage::THE_ACCOUNT_MUST_BE_VERIFIED_AND_HAVE_NO_PLATFORM_ROLE]);
            }
            $user->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
            $this->recordAudit(null, $user, 'platform.superadmin.initial_provisioned', $reason);
            return $user->refresh();
        });
    }

    public function grantPermission(User $actor, string $targetUserId, PlatformPermission $permission, string $reason): void
    {
        DB::transaction(function () use ($actor, $targetUserId, $permission, $reason): void {
            $this->lockPlatformAccess();
            $lockedActor = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $lockedTarget = User::query()->whereKey($targetUserId)->lockForUpdate()->firstOrFail();
            abort_unless($lockedActor->platform_role === PlatformRole::Superadmin, 403);
            if ($lockedTarget->id === $lockedActor->id || $lockedTarget->platform_role === PlatformRole::Superadmin
                || $lockedTarget->email_verified_at === null) {
                throw ValidationException::withMessages(['permission' => ValidationErrorMessage::THIS_PLATFORM_PERMISSION_GRANT_IS_NOT_ALLOWED]);
            }
            if ($lockedTarget->platform_role === null) {
                $lockedTarget->forceFill(['platform_role' => PlatformRole::Admin])->save();
            }
            if ($lockedTarget->platform_role !== PlatformRole::Admin) {
                throw ValidationException::withMessages(['permission' => ValidationErrorMessage::PERMISSIONS_CAN_ONLY_BE_GRANTED_TO_NORMAL_ADMINISTRATORS]);
            }
            $grant = PlatformUserPermission::query()->firstOrCreate([
                'user_id' => $lockedTarget->id, 'permission' => $permission->value,
            ], ['granted_by_user_id' => $lockedActor->id]);
            if ($grant->wasRecentlyCreated) {
                $this->recordAudit($lockedActor, $lockedTarget, 'platform.permission.granted:'.$permission->value, $reason);
            }
        });
    }

    private function lockPlatformAccess(): void
    {
        if (DB::table('platform_access_mutexes')->where('id', 1)->lockForUpdate()->first() === null) {
            throw new \LogicException('The platform access lock row is missing.');
        }
    }

    private function recordAudit(?User $actor, User $subject, string $action, string $reason): void
    {
        PlatformAdminAuditLog::query()->create([
            'actor_user_id' => $actor?->id, 'subject_user_id' => $subject->id,
            'action' => $action, 'reason' => trim($reason),
            'correlation_id' => request()->header('X-Correlation-ID'), 'created_at' => now(),
        ]);
    }
}

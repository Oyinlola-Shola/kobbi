<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\PlatformRole;
use App\Errors\RequestConflictException;
use App\Interfaces\PlatformAdministratorRepositoryInterface;
use App\Models\PlatformAdminAuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final class EloquentPlatformAdministratorRepository implements PlatformAdministratorRepositoryInterface
{
    public function authorize(User $actor): void
    {
        abort_unless($actor->platform_role === PlatformRole::Superadmin, 403);
    }

    public function list(User $actor, int $perPage): CursorPaginator
    {
        $this->authorize($actor);

        return User::query()->whereNotNull('platform_role')->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function create(User $actor, string $userId, string $reason): User
    {
        return DB::transaction(function () use ($actor, $userId, $reason): User {
            $mutex = DB::table('platform_access_mutexes')->where('id', 1)->lockForUpdate()->first();
            abort_if($mutex === null, 503);
            $current = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $this->authorize($current);
            $target = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            if ($target->platform_role !== null || $target->email_verified_at === null || $target->id === $current->id) {
                throw new RequestConflictException();
            }
            $target->forceFill(['platform_role' => PlatformRole::Admin])->save();
            PlatformAdminAuditLog::query()->create(['actor_user_id' => $current->id, 'subject_user_id' => $target->id,
                'action' => 'platform.administrator.created', 'reason' => $reason, 'created_at' => now()]);

            return $target;
        });
    }
}

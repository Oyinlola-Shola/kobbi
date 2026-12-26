<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\UserActivityType;
use App\Interfaces\UserActivityRepositoryInterface;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Contracts\Pagination\CursorPaginator;

final class EloquentUserActivityRepository implements UserActivityRepositoryInterface
{
    public function record(User $user, UserActivityType $type, string $subjectId): void
    {
        UserActivity::query()->create(['user_id' => $user->id, 'type' => $type, 'subject_id' => $subjectId, 'created_at' => now()]);
    }

    public function listForUser(User $user, int $perPage): CursorPaginator
    {
        return UserActivity::query()->where('user_id', $user->id)->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function deleteBefore(string $cutoff): int
    {
        return UserActivity::query()->where('created_at', '<', $cutoff)->delete();
    }
}

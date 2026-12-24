<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Interfaces\InboxNotificationRepositoryInterface;
use App\Models\InboxNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final class EloquentInboxNotificationRepository implements InboxNotificationRepositoryInterface
{
    public function listNotifications(User $user, int $perPage): CursorPaginator
    {
        return InboxNotification::query()->where('user_id', $user->id)->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function markRead(User $user, string $notificationId): InboxNotification
    {
        return DB::transaction(function () use ($user, $notificationId): InboxNotification {
            $notification = InboxNotification::query()->where('user_id', $user->id)->whereKey($notificationId)->lockForUpdate()->firstOrFail();
            if ($notification->read_at === null) {
                $notification->fill(['read_at' => now()])->save();
            }

            return $notification;
        });
    }
}

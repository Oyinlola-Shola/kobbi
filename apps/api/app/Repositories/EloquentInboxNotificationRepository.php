<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Interfaces\InboxNotificationRepositoryInterface;
use App\Models\InboxNotification;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final class EloquentInboxNotificationRepository implements InboxNotificationRepositoryInterface
{
    public function listNotifications(User $user, int $perPage): CursorPaginator
    {
        return InboxNotification::query()->where('user_id', $user->id)->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function emailRecipient(string $notificationId): ?string
    {
        $notification = InboxNotification::query()->whereKey($notificationId)->whereNull('email_delivered_at')->first();
        if ($notification === null) {
            return null;
        }
        $preference = UserPreference::query()->find($notification->user_id);
        if ($preference !== null && ! $preference->email_notifications) {
            return null;
        }

        return User::query()->whereKey($notification->user_id)->whereNotNull('email_verified_at')->value('email');
    }

    public function markEmailDelivered(string $notificationId): void
    {
        InboxNotification::query()->whereKey($notificationId)->whereNull('email_delivered_at')
            ->update(['email_delivered_at' => now()]);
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

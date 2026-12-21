<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\UserNotificationType;
use Illuminate\Support\Str;
use App\Interfaces\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class DatabaseNotificationRepository implements NotificationRepositoryInterface
{
    public function createUserNotification(string $userId, UserNotificationType $type, array $data): void
    {
        DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'user_id' => $userId,
            'type' => $type->value, 'data' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function getUserNotifications(string $userId): LengthAwarePaginator
    {
        return DB::table('notifications')->where('user_id', $userId)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
    }

    public function markUserNotificationRead(string $userId, string $notificationId): void
    {
        DB::transaction(function () use ($userId, $notificationId): void {
            $notification = DB::table('notifications')->where('user_id', $userId)->where('id', $notificationId)
                ->lockForUpdate()->firstOrFail();
            if ($notification->read_at === null) {
                DB::table('notifications')->where('user_id', $userId)->where('id', $notificationId)
                    ->update(['read_at' => now(), 'updated_at' => now()]);
            }
        });
    }
}

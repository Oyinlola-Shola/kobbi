<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\UserNotificationType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface
{
    public function createUserNotification(string $userId, UserNotificationType $type, array $data): void;

    public function getUserNotifications(string $userId): LengthAwarePaginator;

    public function markUserNotificationRead(string $userId, string $notificationId): void;
}

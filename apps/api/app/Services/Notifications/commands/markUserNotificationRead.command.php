<?php

declare(strict_types=1);

namespace App\Services\Notifications\Commands;

use App\Interfaces\NotificationRepositoryInterface;

final readonly class MarkUserNotificationReadCommand
{
    public function __construct(private NotificationRepositoryInterface $notifications) {}

    public function markUserNotificationRead(string $userId, string $notificationId): void
    {
        $this->notifications->markUserNotificationRead($userId, $notificationId);
    }
}

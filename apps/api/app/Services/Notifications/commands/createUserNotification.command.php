<?php

declare(strict_types=1);

namespace App\Services\Notifications\Commands;

use App\Enums\UserNotificationType;
use App\Interfaces\NotificationRepositoryInterface;

final readonly class CreateUserNotificationCommand
{
    public function __construct(private NotificationRepositoryInterface $notifications) {}

    public function createUserNotification(string $userId, UserNotificationType $type, array $data): void
    {
        $this->notifications->createUserNotification($userId, $type, $data);
    }
}

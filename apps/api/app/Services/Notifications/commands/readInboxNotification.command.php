<?php

declare(strict_types=1);

namespace App\Services\Notifications\Commands;

use App\Interfaces\InboxNotificationRepositoryInterface;
use App\Models\User;
use App\Models\InboxNotification;

final readonly class ReadInboxNotificationCommand
{
    public function __construct(private InboxNotificationRepositoryInterface $repository) {}

    public function readInboxNotification(User $user, string $notificationId): InboxNotification
    {
        return $this->repository->markRead($user, $notificationId);
    }
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\InboxNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface InboxNotificationRepositoryInterface
{
    public function listNotifications(User $user, int $perPage): CursorPaginator;

    public function emailRecipient(string $notificationId): ?string;

    public function markEmailDelivered(string $notificationId): void;

    public function markRead(User $user, string $notificationId): InboxNotification;
}

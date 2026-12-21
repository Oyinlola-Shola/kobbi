<?php

declare(strict_types=1);

namespace App\Services\Notifications\Queries;

use App\Interfaces\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetUserNotificationsQuery
{
    public function __construct(private NotificationRepositoryInterface $notifications) {}

    public function getUserNotifications(string $userId): LengthAwarePaginator
    {
        return $this->notifications->getUserNotifications($userId);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Notifications\Queries;

use App\Interfaces\InboxNotificationRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListInboxNotificationsQuery
{
    public function __construct(private InboxNotificationRepositoryInterface $repository) {}

    public function listInboxNotifications(User $user, int $perPage): CursorPaginator
    {
        return $this->repository->listNotifications($user, $perPage);
    }
}

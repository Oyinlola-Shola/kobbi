<?php

declare(strict_types=1);

namespace App\Services\Users\Queries;

use App\Interfaces\UserActivityRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListUserActivityQuery
{
    public function __construct(private UserActivityRepositoryInterface $repository) {}

    public function listUserActivity(User $user, int $perPage): CursorPaginator
    {
        return $this->repository->listForUser($user, $perPage);
    }
}

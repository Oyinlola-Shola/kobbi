<?php

declare(strict_types=1);

namespace App\Services\Users\Queries;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class GetUsersQuery
{
    private const int MAXIMUM_USERS_PER_PAGE = 100;

    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function getUsers(int $numberOfUsersPerPage = 25): CursorPaginator
    {
        $boundedNumberOfUsersPerPage = max(1, min($numberOfUsersPerPage, self::MAXIMUM_USERS_PER_PAGE));

        return $this->userRepository->getUsersOrderedByCreationDate($boundedNumberOfUsersPerPage);
    }
}

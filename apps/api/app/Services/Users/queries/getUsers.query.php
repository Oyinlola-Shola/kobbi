<?php

declare(strict_types=1);

namespace App\Services\Users\Queries;

use App\Constants\PaginationLimits;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class GetUsersQuery
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function getUsers(int $numberOfUsersPerPage = 25): CursorPaginator
    {
        $boundedNumberOfUsersPerPage = max(PaginationLimits::MINIMUM_PER_PAGE, min($numberOfUsersPerPage, PaginationLimits::MAXIMUM_PER_PAGE));

        return $this->userRepository->getUsersOrderedByCreationDate($boundedNumberOfUsersPerPage);
    }
}

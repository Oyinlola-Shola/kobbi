<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Queries;

use App\Interfaces\WithdrawalRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListAdministrationWithdrawalsQuery
{
    public function __construct(private WithdrawalRepositoryInterface $repository) {}

    public function listAdministrationWithdrawals(User $actor, int $perPage): CursorPaginator
    {
        return $this->repository->listAdministration($actor, $perPage);
    }
}

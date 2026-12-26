<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Queries;

use App\Interfaces\WithdrawalRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListStoreWithdrawalsQuery
{
    public function __construct(private WithdrawalRepositoryInterface $repository) {}

    public function listStoreWithdrawals(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        return $this->repository->listStore($actor, $storeId, $perPage);
    }
}

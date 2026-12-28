<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Queries;

use App\Interfaces\PlatformEscrowBalanceRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListPlatformEscrowBalancesQuery
{
    public function __construct(private PlatformEscrowBalanceRepositoryInterface $balances) {}

    public function listPlatformEscrowBalances(User $actor, int $perPage): CursorPaginator
    {
        return $this->balances->latestForAdministrator($actor, $perPage);
    }
}

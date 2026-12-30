<?php

declare(strict_types=1);

namespace App\Services\Settlements\Queries;

use App\Interfaces\SettlementStatementRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListSettlementStatementsQuery
{
    public function __construct(private SettlementStatementRepositoryInterface $repository) {}

    public function listSettlementStatements(User $actor, ?string $storeId, int $perPage): CursorPaginator
    {
        return $storeId === null ? $this->repository->administration($actor, $perPage)
            : $this->repository->store($actor, $storeId, $perPage);
    }
}

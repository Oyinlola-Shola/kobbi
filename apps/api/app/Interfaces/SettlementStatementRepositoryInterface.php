<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface SettlementStatementRepositoryInterface
{
    public function store(User $actor, string $storeId, int $perPage): CursorPaginator;

    public function administration(User $actor, int $perPage): CursorPaginator;
}

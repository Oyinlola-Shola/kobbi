<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Collection;

interface AdministrationReadRepositoryInterface
{
    public function access(User $actor): array;

    public function dashboard(User $actor): array;

    public function users(User $actor, int $perPage): CursorPaginator;

    public function user(User $actor, string $userId): User;

    public function stores(User $actor, int $perPage): CursorPaginator;

    public function store(User $actor, string $storeId): Store;

    public function ledgerTransactions(User $actor, int $perPage): CursorPaginator;

    public function reconciliation(User $actor, int $perPage): CursorPaginator;

    public function auditLogs(User $actor, int $perPage): CursorPaginator;
}

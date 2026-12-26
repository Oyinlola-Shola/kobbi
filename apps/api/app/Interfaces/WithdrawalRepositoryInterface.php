<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\StoreWithdrawal;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface WithdrawalRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function authorize(User $actor, string $storeId, bool $withdraw): void;

    public function lockStore(string $storeId): void;

    public function existing(string $storeId, string $key): ?StoreWithdrawal;

    public function dailyRequested(string $storeId, string $currency): int;

    public function create(array $attributes): StoreWithdrawal;

    public function lock(string $id): StoreWithdrawal;

    public function update(StoreWithdrawal $withdrawal, array $attributes): void;

    public function pending(int $limit): array;

    public function listStore(User $actor, string $storeId, int $perPage): CursorPaginator;

    public function listAdministration(User $actor, int $perPage): CursorPaginator;
}

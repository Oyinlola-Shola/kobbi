<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\PlatformPermission;
use App\Enums\StorePermission;
use App\Enums\WithdrawalStatus;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Interfaces\WithdrawalRepositoryInterface;
use App\Models\Store;
use App\Models\StoreWithdrawal;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final readonly class EloquentWithdrawalRepository implements WithdrawalRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access, private PlatformAccessRepositoryInterface $platform) {}

    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function authorize(User $actor, string $storeId, bool $withdraw): void
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, $withdraw ? StorePermission::FinanceWithdraw : StorePermission::FinanceView);
    }

    public function lockStore(string $storeId): void
    {
        Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
    }

    public function existing(string $storeId, string $key): ?StoreWithdrawal
    {
        return StoreWithdrawal::query()->where('store_id', $storeId)->where('idempotency_key', $key)->first();
    }

    public function dailyRequested(string $storeId, string $currency): int
    {
        return (int) StoreWithdrawal::query()->where('store_id', $storeId)->where('currency', $currency)
            ->where('created_at', '>=', now()->startOfDay())->sum('amount_minor');
    }

    public function create(array $attributes): StoreWithdrawal
    {
        return StoreWithdrawal::query()->create($attributes);
    }

    public function lock(string $id): StoreWithdrawal
    {
        return StoreWithdrawal::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function update(StoreWithdrawal $withdrawal, array $attributes): void
    {
        $withdrawal->fill($attributes)->save();
    }

    public function pending(int $limit): array
    {
        return StoreWithdrawal::query()->whereIn('status', [WithdrawalStatus::Requested, WithdrawalStatus::Submitting,
            WithdrawalStatus::Processing, WithdrawalStatus::Uncertain])->orderBy('updated_at')->limit($limit)->pluck('id')->all();
    }

    public function listStore(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        $this->authorize($actor, $storeId, false);

        return $this->page(StoreWithdrawal::query()->where('store_id', $storeId), $perPage);
    }

    public function listAdministration(User $actor, int $perPage): CursorPaginator
    {
        if (! $this->platform->hasPermission($actor, PlatformPermission::FinanceRead)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::FinanceRead->value);
        }

        return $this->page(StoreWithdrawal::query(), $perPage);
    }

    private function page($query, int $perPage): CursorPaginator
    {
        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}

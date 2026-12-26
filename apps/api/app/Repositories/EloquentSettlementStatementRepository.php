<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\PlatformPermission;
use App\Enums\StorePermission;
use App\Errors\PlatformPermissionRequiredException;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Interfaces\SettlementStatementRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final readonly class EloquentSettlementStatementRepository implements SettlementStatementRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access, private PlatformAccessRepositoryInterface $platform) {}

    public function store(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::FinanceView);

        return $this->page($this->query()->where('orders.store_id', $storeId), $perPage);
    }

    public function administration(User $actor, int $perPage): CursorPaginator
    {
        if (! $this->platform->hasPermission($actor, PlatformPermission::FinanceRead)) {
            throw new PlatformPermissionRequiredException(PlatformPermission::FinanceRead->value);
        }

        return $this->page($this->query(), $perPage);
    }

    private function query()
    {
        return DB::table('escrow_releases')->join('order_escrows', 'order_escrows.id', '=', 'escrow_releases.escrow_id')
            ->join('orders', 'orders.id', '=', 'order_escrows.order_id')
            ->select(['escrow_releases.id', 'escrow_releases.created_at', 'escrow_releases.ledger_transaction_id',
                'orders.id as order_id', 'orders.store_id', 'orders.currency', 'orders.total_minor', 'orders.commission_minor',
                'order_escrows.locked_minor']);
    }

    private function page($query, int $perPage): CursorPaginator
    {
        return $query->orderByDesc('escrow_releases.created_at')->orderByDesc('escrow_releases.id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}

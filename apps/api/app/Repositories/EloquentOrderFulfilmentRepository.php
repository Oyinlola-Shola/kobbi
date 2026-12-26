<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\OrderStatus;
use App\Enums\StorePermission;
use App\Interfaces\OrderFulfilmentRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentOrderFulfilmentRepository implements OrderFulfilmentRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access) {}

    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function storeOrderForUpdate(User $actor, string $storeId, string $orderId): MarketplaceOrder
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::OrdersFulfil, true);

        return MarketplaceOrder::query()->where('store_id', $storeId)->whereKey($orderId)->lockForUpdate()->firstOrFail();
    }

    public function deliveries(User $actor, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, StorePermission::OrdersView);

        return DB::table('order_deliveries')->where('store_id', $storeId)->orderByDesc('dispatched_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function delivery(string $orderId): ?object
    {
        return DB::table('order_deliveries')->where('order_id', $orderId)->first();
    }

    public function saveDelivery(string $orderId, string $storeId, ?string $trackingReference, bool $delivered): void
    {
        if ($delivered) {
            DB::table('order_deliveries')->where('order_id', $orderId)->update(['delivered_at' => now(), 'updated_at' => now()]);

            return;
        }
        DB::table('order_deliveries')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId, 'store_id' => $storeId,
            'tracking_reference' => $trackingReference, 'dispatched_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function confirmReceipt(string $orderId, string $buyerId): void
    {
        DB::table('order_receipts')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId,
            'buyer_user_id' => $buyerId, 'method' => 'buyer', 'confirmed_at' => now()]);
    }

    public function lockEscrow(string $orderId): ?object
    {
        return DB::table('order_escrows')->where('order_id', $orderId)->lockForUpdate()->first();
    }

    public function hasOpenDispute(string $orderId): bool
    {
        return DB::table('order_disputes')->where('order_id', $orderId)->where('status', 'open')->exists();
    }

    public function releaseEscrow(string $escrowId, ?string $transactionId): void
    {
        DB::table('order_escrows')->where('id', $escrowId)->update(['status' => 'released', 'released_at' => now(), 'updated_at' => now()]);
        DB::table('escrow_releases')->insert(['id' => (string) Str::uuid(), 'escrow_id' => $escrowId,
            'ledger_transaction_id' => $transactionId, 'created_at' => now()]);
    }

    public function releasableOrders(int $limit): array
    {
        return MarketplaceOrder::query()->where('status', OrderStatus::ReceiptConfirmed)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('order_escrows')
                ->whereColumn('order_id', 'orders.id')->where('status', 'held')->whereNotNull('fee_settled_at'))
            ->orderBy('created_at')
            ->limit($limit)->pluck('id')->all();
    }
}

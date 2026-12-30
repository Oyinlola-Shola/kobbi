<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaginationLimits;
use App\Enums\OrderStatus;
use App\Enums\StorePermission;
use App\Interfaces\CheckoutRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

final readonly class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function __construct(private StoreAccessRepositoryInterface $access, private CheckoutRepositoryInterface $checkout) {}

    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function buyerOrders(User $user, int $perPage): CursorPaginator
    {
        return $this->page(MarketplaceOrder::query()->where('buyer_user_id', $user->id), $perPage);
    }

    public function buyerOrder(User $user, string $orderId, bool $lock = false): MarketplaceOrder
    {
        return MarketplaceOrder::query()->where('buyer_user_id', $user->id)->whereKey($orderId)
            ->when($lock, fn ($query) => $query->lockForUpdate())->with('items')->firstOrFail();
    }

    public function storeOrders(User $user, string $storeId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::OrdersView);

        return $this->page(MarketplaceOrder::query()->where('store_id', $storeId), $perPage);
    }

    public function productOrders(User $user, string $storeId, string $productId, int $perPage): CursorPaginator
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::OrdersView);
        Product::query()->where('store_id', $storeId)->whereKey($productId)->firstOrFail();

        return $this->page(MarketplaceOrder::query()->where('store_id', $storeId)
            ->whereHas('items', fn ($query) => $query->where('product_id', $productId)), $perPage);
    }

    public function storeOrder(User $user, string $storeId, string $orderId): MarketplaceOrder
    {
        $this->access->verifyStoreMemberHasPermission($user, $storeId, StorePermission::OrdersView);

        return MarketplaceOrder::query()->where('store_id', $storeId)->whereKey($orderId)->with('items')->firstOrFail();
    }

    public function transition(MarketplaceOrder $order, OrderStatus $status, ?string $actorId): void
    {
        $order->fill(['status' => $status])->save();
        $this->checkout->recordEvent($order->id, $actorId, $status->value);
    }

    public function expiredOrders(int $limit): array
    {
        return MarketplaceOrder::query()->where('status', OrderStatus::AwaitingPayment)
            ->where('expires_at', '<=', now())->orderBy('expires_at')->limit($limit)
            ->lock('for update skip locked')->with('items')->get()->all();
    }

    private function page($query, int $perPage): CursorPaginator
    {
        return $query->with('items')->orderByDesc('created_at')->orderByDesc('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }
}

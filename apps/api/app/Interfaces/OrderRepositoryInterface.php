<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\OrderStatus;
use App\Models\MarketplaceOrder;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface OrderRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function buyerOrders(User $user, int $perPage): CursorPaginator;

    public function buyerOrder(User $user, string $orderId, bool $lock = false): MarketplaceOrder;

    public function storeOrders(User $user, string $storeId, int $perPage): CursorPaginator;

    public function productOrders(User $user, string $storeId, string $productId, int $perPage): CursorPaginator;

    public function storeOrder(User $user, string $storeId, string $orderId): MarketplaceOrder;

    public function transition(MarketplaceOrder $order, OrderStatus $status, ?string $actorId): void;

    public function expiredOrders(int $limit): array;
}

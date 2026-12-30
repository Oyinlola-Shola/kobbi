<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\MarketplaceOrder;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface OrderFulfilmentRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function storeOrderForUpdate(User $actor, string $storeId, string $orderId): MarketplaceOrder;

    public function deliveries(User $actor, string $storeId, int $perPage): CursorPaginator;

    public function delivery(string $orderId): ?object;

    public function saveDelivery(string $orderId, string $storeId, ?string $trackingReference, bool $delivered): void;

    public function confirmReceipt(string $orderId, string $buyerId): void;

    public function lockEscrow(string $orderId): ?object;

    public function hasOpenDispute(string $orderId): bool;

    public function releaseEscrow(string $escrowId, ?string $transactionId): void;

    public function releasableOrders(int $limit): array;
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\RefundWorkflowStatus;
use App\Models\User;
use Closure;

interface OrderRefundRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function forDispute(string $id): ?object;

    public function lock(string $id): object;

    public function create(array $attributes): object;

    public function update(string $id, RefundWorkflowStatus $status, ?string $transactionId = null): void;

    public function markPending(string $disputeId, User $actor, string $reason, string $escrowId): void;

    public function complete(object $refund, string $transactionId): void;

    public function pending(int $limit): array;

    public function buyerList(User $buyer, string $orderId): array;
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface OrderDisputeRepositoryInterface
{
    public function listBuyer(User $buyer, string $orderId): array;

    public function create(string $id, string $orderId, string $buyerId, string $reason, string $previousStatus): array;

    public function attachEvidence(User $buyer, string $orderId, string $disputeId, string $mediaId): array;

    public function listAdministration(User $actor, int $perPage): CursorPaginator;

    public function administration(User $actor, string $disputeId): array;

    public function lock(string $disputeId): object;

    public function resolveForSeller(User $actor, string $disputeId, string $reason): void;

    public function authorizeReviewer(User $actor): void;

    public function authorizeResolver(User $actor): void;
}

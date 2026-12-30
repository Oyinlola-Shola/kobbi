<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;

interface StoreOpeningPaymentRepositoryInterface
{
    public function claim(User $owner, string $storeId, int $amount): object;

    public function owned(User $owner, string $storeId): ?object;

    public function saveCheckout(string $id, string $reference, string $url): object;

    public function checkout(string $reference): ?object;

    public function expireCheckout(string $id): void;

    public function ownsCheckout(string $reference): bool;

    public function pending(int $limit): array;

    public function markChecked(string $id): void;

    public function transaction(callable $operation): mixed;

    public function lock(string $id): object;

    public function complete(string $id, string $payment, string $transaction): void;

    public function isPaid(string $storeId): bool;
}

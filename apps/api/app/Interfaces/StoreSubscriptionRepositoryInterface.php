<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;

interface StoreSubscriptionRepositoryInterface
{
    public function find(string $id): ?object;

    public function owned(User $owner, string $storeId): ?object;

    public function claim(User $owner, string $storeId, string $product, int $amount): object;

    public function saveCheckout(string $id, string $reference, string $url): object;

    public function synchronize(string $id, array $subscription): void;

    public function isActive(string $storeId): bool;

    public function byProviderReference(string $reference): ?object;

    public function recordPayment(string $subscription, string $payment, int $amount, int $fee, string $currency, callable $post): bool;

    public function checkout(string $reference): ?object;

    public function expireCheckout(string $id): void;

    public function ownsCheckout(string $reference): bool;
}

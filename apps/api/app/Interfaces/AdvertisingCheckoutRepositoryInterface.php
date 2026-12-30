<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\AdvertisingCampaign;
use App\Models\User;

interface AdvertisingCheckoutRepositoryInterface
{
    public function findByKey(string $key): ?object;

    public function claim(User $actor, AdvertisingCampaign $campaign, int $amount, string $key): object;

    public function saveCheckout(string $id, string $reference, string $url): object;

    public function pending(int $limit): array;

    public function checked(string $id): void;

    public function complete(string $id, string $payment, callable $post): void;

    public function expire(string $id): void;

    public function ownsCheckout(string $reference): bool;
}

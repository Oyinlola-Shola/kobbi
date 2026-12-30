<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentInitializationResult;

interface StoreSubscriptionProviderInterface
{
    public function verifyProduct(string $product, int $amount): bool;

    public function initialize(string $attempt, string $store, string $product, string $email, string $success, string $cancel): PaymentInitializationResult;

    public function checkout(string $reference): array;

    public function subscription(string $reference): array;

    public function portal(string $customer, string $requestKey): string;
}

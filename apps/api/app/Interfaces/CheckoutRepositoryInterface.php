<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Cart;
use App\Models\MarketplaceOrder;
use App\Models\OrderItem;
use App\Models\ShippingOption;
use App\Models\User;
use App\Models\UserAddress;
use Closure;
use Illuminate\Database\Eloquent\Collection;

interface CheckoutRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function lockBuyer(User $user): void;

    public function findByKey(User $user, string $key): ?MarketplaceOrder;

    public function lockCart(User $user, string $cartId): Cart;

    public function address(User $user, string $addressId): UserAddress;

    public function shippingOption(string $storeId, string $optionId): ShippingOption;

    public function eligibleVariants(string $storeId, array $variantIds): Collection;

    public function createOrder(array $attributes): MarketplaceOrder;

    public function createItem(array $attributes): OrderItem;

    public function recordEvent(string $orderId, ?string $actorId, string $status): void;

    public function clearCart(Cart $cart): void;
}

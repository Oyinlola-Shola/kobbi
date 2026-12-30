<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\CheckoutRepositoryInterface;
use App\Models\Cart;
use App\Models\MarketplaceOrder;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ShippingOption;
use App\Models\Store;
use App\Models\User;
use App\Models\UserAddress;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentCheckoutRepository implements CheckoutRepositoryInterface
{
    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function lockBuyer(User $user): void
    {
        User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
    }

    public function findByKey(User $user, string $key): ?MarketplaceOrder
    {
        return MarketplaceOrder::query()->where('buyer_user_id', $user->id)->where('idempotency_key', $key)->first();
    }

    public function lockCart(User $user, string $cartId): Cart
    {
        $cart = Cart::query()->where('user_id', $user->id)->whereKey($cartId)->lockForUpdate()->firstOrFail();
        Store::query()->whereKey($cart->store_id)->lockForUpdate()->firstOrFail();

        return $cart->load('items');
    }

    public function address(User $user, string $addressId): UserAddress
    {
        return UserAddress::query()->where('user_id', $user->id)->whereKey($addressId)->lockForUpdate()->firstOrFail();
    }

    public function shippingOption(string $storeId, string $optionId): ShippingOption
    {
        return ShippingOption::query()->where('store_id', $storeId)->where('active', true)->whereKey($optionId)->firstOrFail();
    }

    public function eligibleVariants(string $storeId, array $variantIds): Collection
    {
        return ProductVariant::query()->where('store_id', $storeId)->whereIn('id', $variantIds)
            ->whereIn('product_id', PublicCatalogueProducts::eligible()->select('products.id'))
            ->where('status', 'active')->with('product')->get()->keyBy('id');
    }

    public function createOrder(array $attributes): MarketplaceOrder
    {
        return MarketplaceOrder::query()->create($attributes);
    }

    public function createItem(array $attributes): OrderItem
    {
        return OrderItem::query()->create($attributes);
    }

    public function recordEvent(string $orderId, ?string $actorId, string $status): void
    {
        DB::table('order_events')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId,
            'actor_user_id' => $actorId, 'status' => $status, 'created_at' => now()]);
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }
}

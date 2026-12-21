<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Errors\CheckoutUnavailableException;
use App\Errors\IdempotencyConflictException;
use App\Interfaces\CheckoutRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseCheckoutRepository implements CheckoutRepositoryInterface
{
    public function checkoutUserCart(string $userId, string $cartId, string $shippingId, string $addressId, string $keyHash): array
    {
        return DB::transaction(function () use ($userId, $cartId, $shippingId, $addressId, $keyHash): array {
            DB::table('users')->where('id', $userId)->lockForUpdate()->firstOrFail();
            $requestHash = hash('sha256', implode(':', [$cartId, $shippingId, $addressId]));
            $existing = DB::table('orders')->where('buyer_user_id', $userId)->where('idempotency_key_hash', $keyHash)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->request_hash, $requestHash)) {
                    throw new IdempotencyConflictException;
                }

                return $this->orderResponse($existing);
            }
            $cart = DB::table('carts')->where('user_id', $userId)->where('id', $cartId)->lockForUpdate()->firstOrFail();
            $address = DB::table('user_addresses')->where('user_id', $userId)->where('id', $addressId)->lockForUpdate()->firstOrFail();
            $shipping = DB::table('shipping_options')->where('store_id', $cart->store_id)->where('id', $shippingId)
                ->where('is_active', true)->lockForUpdate()->first();
            $store = DB::table('stores')->where('id', $cart->store_id)->where('publication_status', StorePublicationStatus::Published->value)
                ->lockForUpdate()->first();
            if ($shipping === null || $store === null) {
                throw new CheckoutUnavailableException;
            }
            $items = $this->lockCartItems($cart->id, $cart->store_id);
            $itemCount = DB::table('cart_items')->where('cart_id', $cart->id)->where('store_id', $cart->store_id)->count();
            if ($items->isEmpty() || $items->count() !== $itemCount) {
                throw new CheckoutUnavailableException;
            }
            $subtotal = 0;
            foreach ($items as $item) {
                if ($item->currency !== $shipping->currency || $item->quantity > $item->quantity_on_hand - $item->quantity_reserved
                    || $item->unit_price_minor > intdiv(PHP_INT_MAX - $subtotal - (int) $shipping->price_minor, (int) $item->quantity)) {
                    throw new CheckoutUnavailableException;
                }
                $subtotal += (int) $item->unit_price_minor * (int) $item->quantity;
            }
            $order = (object) ['id' => (string) Str::uuid(), 'status' => OrderStatus::PendingPayment->value,
                'subtotal_minor' => $subtotal, 'shipping_minor' => (int) $shipping->price_minor,
                'total_minor' => $subtotal + (int) $shipping->price_minor, 'currency' => $shipping->currency];
            DB::table('orders')->insert((array) $order + [
                'buyer_user_id' => $userId, 'store_id' => $cart->store_id, 'cart_id' => $cartId, 'shipping_option_id' => $shippingId,
                'delivery_address' => json_encode([
                    'recipientName' => $address->recipient_name, 'phoneNumber' => $address->phone_number,
                    'addressLine1' => $address->address_line_1, 'addressLine2' => $address->address_line_2,
                    'city' => $address->city, 'region' => $address->region, 'postalCode' => $address->postal_code,
                    'countryCode' => $address->country_code,
                ], JSON_THROW_ON_ERROR), 'idempotency_key_hash' => $keyHash,
                'request_hash' => $requestHash, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($items as $item) {
                $this->reserveItem($order->id, $cart->store_id, $item);
            }
            DB::table('cart_items')->where('cart_id', $cartId)->where('store_id', $cart->store_id)->delete();

            return $this->orderResponse($order);
        });
    }

    private function lockCartItems(string $cartId, string $storeId): Collection
    {
        return DB::table('cart_items')->join('product_variants', 'product_variants.id', '=', 'cart_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('inventory_items', 'inventory_items.product_variant_id', '=', 'product_variants.id')
            ->where('cart_items.cart_id', $cartId)->where('cart_items.store_id', $storeId)
            ->where('products.store_id', $storeId)->where('product_variants.store_id', $storeId)
            ->where('inventory_items.store_id', $storeId)->whereNull('product_variants.archived_at')
            ->where('products.status', ProductStatus::Published->value)->orderBy('inventory_items.id')
            ->select('cart_items.quantity', 'product_variants.id as variant_id', 'product_variants.name as variant_name',
                'products.name as product_name', 'products.price_minor as unit_price_minor', 'products.currency',
                'inventory_items.id as inventory_id', 'inventory_items.quantity_on_hand', 'inventory_items.quantity_reserved')
            ->lockForUpdate()->get();
    }

    private function reserveItem(string $orderId, string $storeId, object $item): void
    {
        DB::table('inventory_items')->where('id', $item->inventory_id)->where('store_id', $storeId)
            ->increment('quantity_reserved', (int) $item->quantity, ['updated_at' => now()]);
        DB::table('stock_reservations')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId,
            'store_id' => $storeId, 'product_variant_id' => $item->variant_id, 'quantity' => $item->quantity, 'created_at' => now()]);
        DB::table('order_items')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId, 'store_id' => $storeId,
            'product_variant_id' => $item->variant_id, 'product_name' => $item->product_name, 'variant_name' => $item->variant_name,
            'quantity' => $item->quantity, 'unit_price_minor' => $item->unit_price_minor, 'currency' => $item->currency]);
    }

    private function orderResponse(object $order): array
    {
        return ['id' => $order->id, 'status' => $order->status,
            'subtotal' => ['amountMinor' => (int) $order->subtotal_minor, 'currency' => $order->currency],
            'shipping' => ['amountMinor' => (int) $order->shipping_minor, 'currency' => $order->currency],
            'total' => ['amountMinor' => (int) $order->total_minor, 'currency' => $order->currency]];
    }
}

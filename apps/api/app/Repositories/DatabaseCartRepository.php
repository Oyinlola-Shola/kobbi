<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Errors\CartStockUnavailableException;
use App\Interfaces\CartRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseCartRepository implements CartRepositoryInterface
{
    public function getUserCarts(string $userId): array
    {
        $carts = DB::table('carts')->join('stores', 'stores.id', '=', 'carts.store_id')
            ->where('carts.user_id', $userId)->select('carts.id', 'carts.store_id', 'stores.slug')->get();

        return $carts->map(function ($cart): array {
            $items = DB::table('cart_items')->join('product_variants', 'product_variants.id', '=', 'cart_items.product_variant_id')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->join('stores', 'stores.id', '=', 'products.store_id')
                ->where('cart_items.cart_id', $cart->id)->where('cart_items.store_id', $cart->store_id)
                ->where('products.status', ProductStatus::Published->value)
                ->where('stores.publication_status', StorePublicationStatus::Published->value)
                ->whereNull('product_variants.archived_at')
                ->select('cart_items.quantity', 'product_variants.id as variant_id', 'products.id as product_id',
                    'products.name', 'products.price_minor', 'products.currency')->get();

            return ['id' => $cart->id, 'storeId' => $cart->store_id, 'storeSlug' => $cart->slug,
                'items' => $items->map(static fn ($item): array => [
                    'variantId' => $item->variant_id, 'productId' => $item->product_id, 'name' => $item->name,
                    'quantity' => (int) $item->quantity, 'unitPrice' => ['amountMinor' => (int) $item->price_minor, 'currency' => $item->currency],
                ])->all()];
        })->all();
    }

    public function setUserCartItem(string $userId, string $storeId, string $variantId, int $quantity): void
    {
        DB::transaction(function () use ($userId, $storeId, $variantId, $quantity): void {
            DB::table('users')->where('id', $userId)->lockForUpdate()->firstOrFail();
            $item = DB::table('inventory_items')->join('product_variants', 'product_variants.id', '=', 'inventory_items.product_variant_id')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->join('stores', 'stores.id', '=', 'products.store_id')
                ->where('inventory_items.store_id', $storeId)->where('product_variants.id', $variantId)
                ->whereNull('product_variants.archived_at')->where('products.status', ProductStatus::Published->value)
                ->where('stores.publication_status', StorePublicationStatus::Published->value)
                ->select('inventory_items.quantity_on_hand', 'inventory_items.quantity_reserved')->lockForUpdate()->firstOrFail();
            if ($quantity > $item->quantity_on_hand - $item->quantity_reserved) {
                throw new CartStockUnavailableException;
            }
            $cart = DB::table('carts')->where('user_id', $userId)->where('store_id', $storeId)->first();
            if ($cart === null) {
                $cart = (object) ['id' => (string) Str::uuid()];
                DB::table('carts')->insert(['id' => $cart->id, 'user_id' => $userId, 'store_id' => $storeId,
                    'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('cart_items')->upsert([[
                'id' => (string) Str::uuid(), 'store_id' => $storeId, 'cart_id' => $cart->id,
                'product_variant_id' => $variantId, 'quantity' => $quantity, 'created_at' => now(), 'updated_at' => now(),
            ]], ['cart_id', 'product_variant_id'], ['quantity', 'updated_at']);
        });
    }

    public function removeUserCartItem(string $userId, string $storeId, string $variantId): void
    {
        $cartId = DB::table('carts')->where('user_id', $userId)->where('store_id', $storeId)->value('id');
        if ($cartId !== null) {
            DB::table('cart_items')->where('cart_id', $cartId)->where('store_id', $storeId)
                ->where('product_variant_id', $variantId)->delete();
        }
    }
}

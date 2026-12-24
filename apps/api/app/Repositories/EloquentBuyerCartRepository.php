<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\CartLimits;
use App\Enums\ProductVariantStatus;
use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EloquentBuyerCartRepository implements BuyerCartRepositoryInterface
{
    public function listCarts(User $user): Collection
    {
        return Cart::query()->where('user_id', $user->id)->with($this->relations())->orderBy('store_id')->get();
    }

    public function getCart(User $user, string $storeId): Cart
    {
        return Cart::query()->where('user_id', $user->id)->where('store_id', $storeId)
            ->with($this->relations())->firstOrFail();
    }

    public function setItem(User $user, string $storeId, string $variantId, int $quantity): Cart
    {
        return DB::transaction(function () use ($user, $storeId, $variantId, $quantity): Cart {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $variant = ProductVariant::query()->whereKey($variantId)->where('store_id', $storeId)
                ->where('status', ProductVariantStatus::Active)->whereHas('inventoryItem')
                ->whereIn('product_id', PublicCatalogueProducts::eligible()->select('products.id'))->firstOrFail();
            $available = $variant->inventoryItem->quantity_on_hand - $variant->inventoryItem->quantity_reserved;
            if ($quantity < 1 || $quantity > CartLimits::MAXIMUM_QUANTITY || $quantity > $available) {
                throw ValidationException::withMessages(['quantity' => 'The requested quantity is unavailable.']);
            }
            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id, 'store_id' => $storeId]);
            $existing = $cart->items()->where('product_variant_id', $variantId)->exists();
            if (! $existing && $cart->items()->count() >= CartLimits::MAXIMUM_LINES) {
                throw ValidationException::withMessages(['variantId' => 'The cart item limit has been reached.']);
            }
            $cart->items()->updateOrCreate(['product_variant_id' => $variantId], ['store_id' => $storeId, 'quantity' => $quantity]);

            return $cart->load($this->relations());
        });
    }

    public function removeItem(User $user, string $storeId, string $itemId): Cart
    {
        return DB::transaction(function () use ($user, $storeId, $itemId): Cart {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::query()->where('user_id', $user->id)->where('store_id', $storeId)->firstOrFail();
            $cart->items()->whereKey($itemId)->firstOrFail()->delete();

            return $cart->load($this->relations());
        });
    }

    private function relations(): array
    {
        return ['items.variant' => fn ($query) => $query->where('status', ProductVariantStatus::Active)
            ->whereIn('product_id', PublicCatalogueProducts::eligible()->select('products.id'))
            ->with(['product', 'inventoryItem'])];
    }
}

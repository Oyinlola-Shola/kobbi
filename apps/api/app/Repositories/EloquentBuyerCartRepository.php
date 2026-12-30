<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\CartLimits;
use App\Enums\ProductVariantStatus;
use App\Interfaces\BuyerCartRepositoryInterface;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use App\Interfaces\UserActivityRepositoryInterface;
use App\Enums\UserActivityType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class EloquentBuyerCartRepository implements BuyerCartRepositoryInterface
{
    public function __construct(private UserActivityRepositoryInterface $activity) {}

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
            $item = $cart->items()->firstOrNew(['product_variant_id' => $variantId]);
            if (! $item->exists) {
                $item->fill(['store_id' => $storeId, 'price_at_add_minor' => $variant->price_minor, 'currency_at_add' => $variant->currency]);
            }
            $item->fill(['quantity' => $quantity])->save();

            $this->activity->record($user, UserActivityType::CartUpdated, $cart->id);

            return $cart->load($this->relations());
        });
    }

    public function updateItem(User $user, string $storeId, string $itemId, int $quantity): Cart
    {
        return DB::transaction(function () use ($user, $storeId, $itemId, $quantity): Cart {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::query()->where('user_id', $user->id)->where('store_id', $storeId)->firstOrFail();
            $item = $cart->items()->whereKey($itemId)->firstOrFail();

            return $this->setItem($user, $storeId, $item->product_variant_id, $quantity);
        });
    }

    public function deleteCart(User $user, string $storeId): void
    {
        DB::transaction(function () use ($user, $storeId): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::query()->where('user_id', $user->id)->where('store_id', $storeId)->firstOrFail();
            $this->activity->record($user, UserActivityType::CartDeleted, $cart->id);
            $cart->delete();
        });
    }

    public function removeItem(User $user, string $storeId, string $itemId): Cart
    {
        return DB::transaction(function () use ($user, $storeId, $itemId): Cart {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::query()->where('user_id', $user->id)->where('store_id', $storeId)->firstOrFail();
            $cart->items()->whereKey($itemId)->firstOrFail()->delete();
            $this->activity->record($user, UserActivityType::CartUpdated, $cart->id);

            return $cart->load($this->relations());
        });
    }

    private function relations(): array
    {
        return ['items.variant' => fn ($query) => $query->where('status', ProductVariantStatus::Active)
            ->whereIn('product_id', PublicCatalogueProducts::eligible()->select('products.id'))
            ->with(['product' => fn ($product) => $product->withCount('reviews')->withAvg('reviews', 'rating'), 'inventoryItem'])];
    }
}

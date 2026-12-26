<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BuyerCartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cart = $this->resource;
        assert($cart instanceof Cart);

        return [
            'id' => $cart->id, 'storeId' => $cart->store_id,
            'items' => $cart->items->map(function ($item): array {
                $variant = $item->variant;
                $inventory = $variant?->inventoryItem;
                $available = $inventory === null ? 0 : $inventory->quantity_on_hand - $inventory->quantity_reserved;

                return [
                    'id' => $item->id, 'variantId' => $item->product_variant_id, 'quantity' => $item->quantity,
                    'available' => $available >= $item->quantity,
                    'priceChanged' => $variant !== null && ($variant->price_minor !== $item->price_at_add_minor || $variant->currency !== $item->currency_at_add),
                    'price' => $variant === null ? null : ['amountMinor' => $variant->price_minor, 'currency' => $variant->currency],
                ];
            })->values(),
        ];
    }
}

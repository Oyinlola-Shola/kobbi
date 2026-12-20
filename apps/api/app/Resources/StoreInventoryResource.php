<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreInventoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $inventory = $this->resource;
        assert($inventory instanceof InventoryItem);
        return [
            'variantId' => $inventory->product_variant_id,
            'variantName' => $inventory->variant->name,
            'sku' => $inventory->variant->sku,
            'productId' => $inventory->variant->product->id,
            'productName' => $inventory->variant->product->name,
            'quantityOnHand' => $inventory->quantity_on_hand,
            'quantityReserved' => $inventory->quantity_reserved,
            'quantityAvailable' => $inventory->quantity_on_hand - $inventory->quantity_reserved,
        ];
    }
}

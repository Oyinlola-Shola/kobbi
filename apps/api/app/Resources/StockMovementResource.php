<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $movement = $this->resource;
        assert($movement instanceof StockMovement);

        return ['id' => $movement->id, 'storeId' => $movement->store_id, 'inventoryItemId' => $movement->inventory_item_id,
            'actorId' => $movement->user_id, 'type' => $movement->movement_type->value, 'quantityChange' => $movement->quantity_change,
            'reason' => $movement->reason, 'reference' => $movement->reference, 'createdAt' => $movement->created_at];
    }
}

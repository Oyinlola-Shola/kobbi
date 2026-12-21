<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'variantId' => $this->product_variant_id,
            'quantityDelta' => (int) $this->quantity_delta,
            'reason' => $this->reason,
            'createdAt' => $this->created_at,
        ];
    }
}

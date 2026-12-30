<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $delivery = $this->resource;

        return ['id' => $delivery->id, 'orderId' => $delivery->order_id, 'storeId' => $delivery->store_id,
            'trackingReference' => $delivery->tracking_reference, 'dispatchedAt' => $delivery->dispatched_at,
            'deliveredAt' => $delivery->delivered_at];
    }
}

<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdministrationDisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $dispute = $this->resource;

        return ['id' => $dispute->id, 'orderId' => $dispute->order_id, 'buyerId' => $dispute->buyer_user_id,
            'reason' => $dispute->reason, 'status' => $dispute->status, 'createdAt' => $dispute->created_at];
    }
}

<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdvertisingCampaignResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $campaign = $this->resource;

        return ['id' => $campaign->id, 'storeId' => $campaign->store_id, 'productId' => $campaign->product_id,
            'name' => $campaign->name, 'budget' => ['amountMinor' => $campaign->budget_minor, 'currency' => $campaign->currency],
            'fundedMinor' => $campaign->funded_minor, 'spentMinor' => $campaign->spent_minor, 'status' => $campaign->status->value, 'reviewReason' => $campaign->review_reason];
    }
}

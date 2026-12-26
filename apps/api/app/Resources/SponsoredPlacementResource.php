<?php

declare(strict_types=1);

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SponsoredPlacementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = (new PublicProductSummaryResource($this->resource['product']))->resolve($request);
        $product['isSponsored'] = true;

        return ['product' => $product, 'token' => $this->resource['token']];
    }
}

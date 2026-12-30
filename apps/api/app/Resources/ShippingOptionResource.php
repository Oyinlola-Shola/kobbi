<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\ShippingOption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ShippingOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $option = $this->resource;
        assert($option instanceof ShippingOption);

        return ['id' => $option->id, 'name' => $option->name, 'countryCode' => $option->country_code,
            'price' => ['amountMinor' => $option->price_minor, 'currency' => $option->currency], 'active' => $option->active];
    }
}

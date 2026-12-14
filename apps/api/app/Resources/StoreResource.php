<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $store = $this->resource;
        assert($store instanceof Store);

        return [
            'id' => $store->id,
            'name' => $store->name,
            'publicationStatus' => $store->publication_status->value,
            'createdAt' => $store->created_at?->toIso8601String(),
        ];
    }
}

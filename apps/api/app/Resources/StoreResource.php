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
            'description' => $store->description,
            'supportEmail' => $store->support_email,
            'slug' => $store->slug,
            'appearance' => [
                'themeTemplate' => $store->theme_template->value,
                'colorTheme' => $store->color_theme->value,
            ],
            'timezone' => $store->timezone,
            'publicationStatus' => $store->publication_status->value,
            'createdAt' => $store->created_at?->toIso8601String(),
        ];
    }
}

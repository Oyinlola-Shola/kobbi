<?php

declare(strict_types=1);

namespace App\Resources;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MarketplaceStoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $store = $this->resource;
        assert($store instanceof Store);

        return [
            'slug' => $store->slug,
            'name' => $store->name,
            'description' => $store->description,
            'supportEmail' => $store->support_email,
            'appearance' => [
                'themeTemplate' => $store->theme_template->value,
                'colorTheme' => $store->color_theme->value,
            ],
        ];
    }
}

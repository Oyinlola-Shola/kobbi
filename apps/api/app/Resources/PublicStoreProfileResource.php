<?php

declare(strict_types=1);

namespace App\Resources;

use App\Interfaces\MediaStorageInterface;
use App\Constants\StoreAppearanceDefaults;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PublicStoreProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $store = $this->resource['store'];
        $template = $store->getAttribute('theme_template') ?? StoreAppearanceDefaults::THEME_TEMPLATE;
        $color = $store->getAttribute('color_theme') ?? StoreAppearanceDefaults::COLOR_THEME;

        return [
            'slug' => $store->slug,
            'name' => $store->name,
            'coverImageUrl' => $store->coverMediaFile
                ? app(MediaStorageInterface::class)->getPublicMediaUrl($store->coverMediaFile->object_key) : null,
            'appearance' => [
                'themeTemplate' => $template instanceof BackedEnum ? $template->value : $template,
                'colorTheme' => $color instanceof BackedEnum ? $color->value : $color,
            ],
            'collections' => $this->resource['collections']->map(fn ($collection): array => [
                'slug' => $collection->slug,
                'name' => $collection->name,
                'description' => $collection->description,
            ])->values()->all(),
        ];
    }
}

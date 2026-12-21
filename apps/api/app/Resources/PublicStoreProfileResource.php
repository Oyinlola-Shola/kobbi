<?php

declare(strict_types=1);

namespace App\Resources;

use App\Interfaces\MediaStorageInterface;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PublicStoreProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $store = $this->resource['store'];
        $template = $store->getAttribute('theme_template');
        $color = $store->getAttribute('color_theme');

        return [
            'slug' => $store->slug,
            'name' => $store->name,
            'coverImageUrl' => $store->coverMediaFile
                ? app(MediaStorageInterface::class)->getPublicMediaUrl($store->coverMediaFile->object_key) : null,
            'appearance' => $template !== null && $color !== null ? [
                'themeTemplate' => $template instanceof BackedEnum ? $template->value : $template,
                'colorTheme' => $color instanceof BackedEnum ? $color->value : $color,
            ] : null,
            'collections' => $this->resource['collections']->map(fn ($collection): array => [
                'slug' => $collection->slug,
                'name' => $collection->name,
                'description' => $collection->description,
            ])->values()->all(),
        ];
    }
}

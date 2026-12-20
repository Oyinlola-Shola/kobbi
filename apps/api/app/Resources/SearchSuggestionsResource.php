<?php

declare(strict_types=1);

namespace App\Resources;

use App\Constants\CatalogueRouteConstants;
use App\Enums\SearchSuggestionKind;
use App\Interfaces\MediaStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SearchSuggestionsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $storage = app(MediaStorageInterface::class);
        $categories = collect($this->resource['categories'])->map(fn ($category): array => [
            'kind' => SearchSuggestionKind::Category->value, 'label' => $category->name,
            'secondaryLabel' => SearchSuggestionKind::Category->label(), 'href' => CatalogueRouteConstants::CATEGORY_PATH.$category->slug,
            'imageUrl' => null,
        ]);
        $stores = collect($this->resource['stores'])->map(fn ($store): array => [
            'kind' => SearchSuggestionKind::Store->value, 'label' => $store->name,
            'secondaryLabel' => SearchSuggestionKind::Store->label(), 'href' => CatalogueRouteConstants::STORE_PATH.$store->slug,
            'imageUrl' => $store->coverMediaFile ? $storage->getPublicMediaUrl($store->coverMediaFile->object_key) : null,
        ]);
        $products = collect($this->resource['products'])->map(fn ($product): array => [
            'kind' => SearchSuggestionKind::Product->value, 'label' => $product->name,
            'secondaryLabel' => $product->store->name, 'href' => '/'.$product->store->slug.'/'.$product->slug,
            'imageUrl' => $storage->getPublicMediaUrl($product->images->first()->mediaFile->object_key),
        ]);

        return $categories->concat($stores)->concat($products)->values()->all();
    }
}

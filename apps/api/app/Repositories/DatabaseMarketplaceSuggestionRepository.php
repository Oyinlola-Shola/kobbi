<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\MarketplaceSearchLimits;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Interfaces\MarketplaceSuggestionRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseMarketplaceSuggestionRepository implements MarketplaceSuggestionRepositoryInterface
{
    public function getMarketplaceSearchSuggestions(string $query, ?string $storeSlug): array
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
        $products = DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')
            ->where('products.status', ProductStatus::Published->value)
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->whereRaw("LOWER(products.name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
            ->when($storeSlug !== null, fn ($builder) => $builder->where('stores.slug', $storeSlug))
            ->orderBy('products.name')->orderBy('products.id')->limit(MarketplaceSearchLimits::MAXIMUM_SUGGESTIONS)
            ->get(['products.name', 'products.slug', 'stores.slug as store_slug', 'stores.name as store_name']);
        $suggestions = $products->map(static fn ($product): array => [
            'kind' => 'product', 'label' => $product->name, 'secondaryLabel' => $product->store_name,
            'href' => '/'.$product->store_slug.'/'.$product->slug, 'imageUrl' => null,
        ])->all();
        if ($storeSlug !== null) {
            return $suggestions;
        }
        $stores = DB::table('stores')->where('publication_status', StorePublicationStatus::Published->value)
            ->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])->orderBy('name')
            ->limit(MarketplaceSearchLimits::MAXIMUM_SUGGESTIONS)->get(['name', 'slug']);
        $categories = DB::table('categories')->where('is_active', true)
            ->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])->orderBy('name')
            ->limit(MarketplaceSearchLimits::MAXIMUM_SUGGESTIONS)->get(['name', 'slug']);
        foreach ($stores as $store) {
            $suggestions[] = ['kind' => 'store', 'label' => $store->name, 'secondaryLabel' => 'Store',
                'href' => '/stores/'.$store->slug, 'imageUrl' => null];
        }
        foreach ($categories as $category) {
            $suggestions[] = ['kind' => 'category', 'label' => $category->name, 'secondaryLabel' => 'Category',
                'href' => '/categories/'.$category->slug, 'imageUrl' => null];
        }

        return array_slice($suggestions, 0, MarketplaceSearchLimits::MAXIMUM_SUGGESTIONS);
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ProductStatus;
use App\Enums\OrderStatus;
use App\Enums\StorePublicationStatus;
use App\Interfaces\MarketplaceIndexRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseMarketplaceIndexRepository implements MarketplaceIndexRepositoryInterface
{
    public function getTrendingMarketplaceStoreSlugs(): array
    {
        return DB::table('stores')->where('publication_status', StorePublicationStatus::Published->value)
            ->selectSub(DB::table('orders')->whereColumn('orders.store_id', 'stores.id')->where('orders.status', OrderStatus::Paid->value)
                ->where('orders.created_at', '>=', now()->subDays(30))->selectRaw('count(*)'), 'recent_orders')
            ->addSelect('stores.slug')->orderByDesc('recent_orders')->orderByDesc('created_at')->orderBy('slug')->limit(6)->get()->pluck('slug')->all();
    }

    public function getMarketplaceCategory(string $slug): object
    {
        return DB::table('categories')->where('slug', $slug)->where('is_active', true)->firstOrFail(['id', 'name', 'slug']);
    }

    public function getMarketplaceIndex(): array
    {
        $stores = DB::table('stores')->where('publication_status', StorePublicationStatus::Published->value);
        $products = DB::table('products')->join('stores', 'stores.id', '=', 'products.store_id')
            ->where('stores.publication_status', StorePublicationStatus::Published->value)
            ->where('products.status', ProductStatus::Published->value)
            ->orderBy('stores.slug')->orderBy('products.slug')->get(['stores.slug as store_slug', 'products.slug']);

        return [
            'storeSlugs' => $stores->orderBy('slug')->pluck('slug')->all(),
            'products' => $products->map(static fn ($product): array => [
                'storeSlug' => $product->store_slug, 'productSlug' => $product->slug,
            ])->all(),
            'categorySlugs' => DB::table('categories')->where('is_active', true)->orderBy('slug')->pluck('slug')->all(),
        ];
    }

    public function getMarketplaceCategories(): array
    {
        return DB::table('categories')->where('is_active', true)->orderBy('name')
            ->get(['id', 'name', 'slug'])->all();
    }
}

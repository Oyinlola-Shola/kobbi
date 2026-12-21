<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Resources\MarketplaceProductResource;
use App\Services\AdCampaigns\Queries\GetSponsoredAdvertisingCampaignsQuery;
use App\Services\Products\Queries\GetMarketplaceDealsQuery;
use App\Services\Products\Queries\GetMarketplaceProductBySlugQuery;
use App\Services\Products\Queries\GetMarketplaceStoreProductsQuery;
use App\Validators\MarketplaceStoreProductsRequest;
use App\Services\Products\Queries\GetMarketplaceProductQuery;
use App\Services\Products\Queries\GetMarketplaceProductsQuery;
use App\Validators\MarketplaceSearchRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class MarketplaceProductController extends Controller
{
    public function deals(GetMarketplaceDealsQuery $query): AnonymousResourceCollection
    {
        return MarketplaceProductResource::collection($query->getMarketplaceDeals());
    }

    public function search(MarketplaceSearchRequest $request, GetMarketplaceProductsQuery $query, GetSponsoredAdvertisingCampaignsQuery $sponsored): AnonymousResourceCollection
    {
        $data = $request->validated();
        $ads = isset($data['store']) || (int) ($data['page'] ?? 1) > 1
            ? [] : $sponsored->getSponsoredAdvertisingCampaigns('search', $data['q'], null);

        return MarketplaceProductResource::collection($query->getMarketplaceProducts($data['store'] ?? null, $data['q']))
            ->additional(['sponsored' => $ads]);
    }

    public function index(GetMarketplaceProductsQuery $query): AnonymousResourceCollection
    {
        return MarketplaceProductResource::collection($query->getMarketplaceProducts(null));
    }

    public function storeProducts(MarketplaceStoreProductsRequest $request, string $marketplaceSlug, GetMarketplaceStoreProductsQuery $query): AnonymousResourceCollection
    {
        return MarketplaceProductResource::collection($query->getMarketplaceStoreProducts($marketplaceSlug, $request->validated()));
    }

    public function storeProduct(string $marketplaceSlug, string $productSlug, GetMarketplaceProductBySlugQuery $query): MarketplaceProductResource
    {
        return new MarketplaceProductResource($query->getMarketplaceProductBySlug($marketplaceSlug, $productSlug));
    }

    public function show(string $product, GetMarketplaceProductQuery $query): MarketplaceProductResource
    {
        return new MarketplaceProductResource($query->getMarketplaceProduct($product));
    }
}

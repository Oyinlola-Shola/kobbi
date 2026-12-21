<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Resources\MarketplaceStoreResource;
use App\Services\Stores\Queries\GetMarketplaceStoreQuery;
use App\Services\Stores\Queries\GetMarketplaceStoresQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class MarketplaceStoreController extends Controller
{
    public function index(GetMarketplaceStoresQuery $query): AnonymousResourceCollection
    {
        return MarketplaceStoreResource::collection($query->getMarketplaceStores());
    }

    public function show(string $marketplaceSlug, GetMarketplaceStoreQuery $query): MarketplaceStoreResource
    {
        return new MarketplaceStoreResource($query->getMarketplaceStore($marketplaceSlug));
    }
}

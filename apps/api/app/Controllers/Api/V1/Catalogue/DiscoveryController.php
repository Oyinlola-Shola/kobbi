<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Services\Discovery\Queries\GetCatalogIndexQuery;
use App\Services\Discovery\Queries\ListDealsQuery;
use App\Services\Discovery\Queries\GetCategoryPageQuery;
use App\Resources\CategoryPageResource;
use App\Resources\MarketplaceHomeResource;
use App\Services\Discovery\Queries\GetMarketplaceHomeQuery;
use Illuminate\Http\Request;
use App\Resources\PublicProductSummaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class DiscoveryController extends Controller
{
    public function home(Request $request, GetMarketplaceHomeQuery $query): JsonResponse
    {
        return response()->json(['data' => (new MarketplaceHomeResource($query->getMarketplaceHome()))->resolve($request)]);
    }

    public function index(GetCatalogIndexQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getCatalogIndex()]);
    }

    public function deals(ListDealsQuery $query): AnonymousResourceCollection
    {
        return PublicProductSummaryResource::collection($query->listDeals());
    }

    public function category(string $categorySlug, Request $request, GetCategoryPageQuery $query): JsonResponse
    {
        $page = $query->getCategoryPage($categorySlug);

        return response()->json(['data' => (new CategoryPageResource($page))->resolve($request)]);
    }
}

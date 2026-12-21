<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Resources\MarketplaceProductResource;
use App\Resources\MarketplaceHomeResource;
use App\Services\Discovery\Queries\GetMarketplaceHomeQuery;
use App\Services\AdCampaigns\Queries\GetSponsoredAdvertisingCampaignsQuery;
use Illuminate\Http\Request;
use App\Services\Discovery\Queries\GetMarketplaceCategoriesQuery;
use App\Services\Discovery\Queries\GetMarketplaceCategoryPageQuery;
use App\Services\Discovery\Queries\GetMarketplaceDiscoveryFeedQuery;
use App\Services\Discovery\Queries\GetMarketplaceIndexQuery;
use App\Services\Discovery\Queries\GetMarketplaceSearchSuggestionsQuery;
use App\Validators\MarketplaceSearchRequest;
use Illuminate\Http\JsonResponse;

final class MarketplaceDiscoveryController extends Controller
{
    public function home(GetMarketplaceHomeQuery $query): MarketplaceHomeResource
    {
        return new MarketplaceHomeResource($query->getMarketplaceHome());
    }

    public function feed(Request $request, GetMarketplaceDiscoveryFeedQuery $query, GetSponsoredAdvertisingCampaignsQuery $sponsored): JsonResponse
    {
        $feed = $query->getMarketplaceDiscoveryFeed();
        $ads = $request->has('cursor') ? [] : $sponsored->getSponsoredAdvertisingCampaigns('discovery', null, null);

        return response()->json(['data' => [
            'products' => MarketplaceProductResource::collection($feed->getCollection()),
            'sponsored' => $ads,
            'nextCursor' => $feed->nextCursor()?->encode(),
        ]]);
    }

    public function suggestions(MarketplaceSearchRequest $request, GetMarketplaceSearchSuggestionsQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getMarketplaceSearchSuggestions(
            $request->validated('q'), $request->validated('store'),
        )]);
    }

    public function category(string $categorySlug, GetMarketplaceCategoryPageQuery $query): JsonResponse
    {
        $page = $query->getMarketplaceCategoryPage($categorySlug);
        $items = $page['products'];

        return response()->json(['data' => [
            'category' => $page['category'],
            'products' => MarketplaceProductResource::collection($items->getCollection()),
            'pagination' => ['currentPage' => $items->currentPage(), 'lastPage' => $items->lastPage(), 'total' => $items->total()],
        ]]);
    }

    public function index(GetMarketplaceIndexQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getMarketplaceIndex()]);
    }

    public function categories(GetMarketplaceCategoriesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getMarketplaceCategories()]);
    }
}

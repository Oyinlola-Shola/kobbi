<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Resources\MarketplaceProductResource;
use App\Services\Collections\Queries\GetMarketplaceCollectionPageQuery;
use App\Services\Collections\Queries\GetMarketplaceCollectionsQuery;
use Illuminate\Http\JsonResponse;

final class MarketplaceCollectionController extends Controller
{
    public function index(GetMarketplaceCollectionsQuery $query): JsonResponse
    {
        return response()->json($query->getMarketplaceCollections());
    }

    public function show(string $marketplaceSlug, string $collectionSlug, GetMarketplaceCollectionPageQuery $query): JsonResponse
    {
        $page = $query->getMarketplaceCollectionPage($marketplaceSlug, $collectionSlug);
        $products = $page['products'];

        return response()->json(['data' => [
            'collection' => $page['collection'],
            'products' => MarketplaceProductResource::collection($products->getCollection()),
            'pagination' => ['currentPage' => $products->currentPage(), 'lastPage' => $products->lastPage(), 'total' => $products->total()],
        ]]);
    }
}

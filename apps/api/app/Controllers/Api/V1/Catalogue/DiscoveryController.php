<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Services\Discovery\Queries\GetCatalogIndexQuery;
use App\Services\Discovery\Queries\ListDealsQuery;
use App\Resources\PublicProductSummaryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class DiscoveryController extends Controller
{
    public function index(GetCatalogIndexQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getCatalogIndex()]);
    }

    public function deals(ListDealsQuery $query): AnonymousResourceCollection
    {
        return PublicProductSummaryResource::collection($query->listDeals());
    }
}

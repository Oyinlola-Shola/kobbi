<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\PublicProductSummaryResource;
use App\Services\Products\Queries\ListPublishedStoreProductsQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Validators\PublicStoreProductsRequest;

final class PublicStoreProductController extends Controller
{
    public function index(string $storeSlug, PublicStoreProductsRequest $request, ListPublishedStoreProductsQuery $query): AnonymousResourceCollection
    {
        return PublicProductSummaryResource::collection($query->listPublishedStoreProducts($storeSlug, $request->filters()));
    }
}

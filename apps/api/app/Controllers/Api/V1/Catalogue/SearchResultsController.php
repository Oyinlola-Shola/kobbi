<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Resources\PublicProductSummaryResource;
use App\Services\Products\Queries\SearchPublicProductsQuery;
use App\Validators\PublicProductSearchRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SearchResultsController extends Controller
{
    public function index(PublicProductSearchRequest $request, SearchPublicProductsQuery $query): AnonymousResourceCollection
    {
        return PublicProductSummaryResource::collection($query->searchPublicProducts($request->validated()));
    }
}

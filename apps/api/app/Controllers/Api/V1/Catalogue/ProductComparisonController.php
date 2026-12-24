<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Resources\ProductComparisonResource;
use App\Services\Products\Queries\ComparePublicProductsQuery;
use App\Validators\ProductComparisonRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductComparisonController extends Controller
{
    public function index(ProductComparisonRequest $request, ComparePublicProductsQuery $query): AnonymousResourceCollection
    {
        return ProductComparisonResource::collection($query->comparePublicProducts($request->validated('productIds')));
    }
}

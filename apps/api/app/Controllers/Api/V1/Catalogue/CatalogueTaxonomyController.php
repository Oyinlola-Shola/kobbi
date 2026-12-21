<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Services\Attributes\Queries\ListProductAttributesQuery;
use App\Services\Brands\Queries\ListBrandsQuery;
use App\Services\Categories\Queries\ListCategoriesQuery;
use Illuminate\Http\JsonResponse;

final class CatalogueTaxonomyController extends Controller
{
    public function categories(ListCategoriesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listCategories()]);
    }

    public function discoveryCategories(ListCategoriesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listCategoryNavigation()]);
    }

    public function brands(ListBrandsQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listBrands()]);
    }

    public function attributes(ListProductAttributesQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listProductAttributes()]);
    }
}

<?php

declare(stistrict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Products\Queries\ListProductComparisonsQuery;

final class ProductComparisonController
{
    public function index(Request $request, ListProductComparisonsQuery $query): JsonResponse
    {
        $comparisons = $query->listComparisons(
            $request->query('productIds') ?? '',
            $request->user()
        );
        return response()->json(['data' => $comparisons]);
    }
}

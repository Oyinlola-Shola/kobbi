<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Search\Queries\GetSearchResultsQuery;

final class SearchResultsController
{
    public function index(Request $request, GetSearchResultsQuery $query): JsonResponse
    {
        $results = $query->getSearchResults(
            $request->query('q') ?? '',
            $request->query('store') ?? null,
            (int)($request->query('page') ?? 1),
            (int)($request->query('perPage') ?? 10)
        );
        return response()->json(['data' => $results]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Resources\SearchSuggestionsResource;
use App\Services\Search\Queries\GetSearchSuggestionsQuery;
use App\Validators\SearchSuggestionsRequest;
use Illuminate\Http\JsonResponse;

final class SearchController extends Controller
{
    public function suggestions(SearchSuggestionsRequest $request, GetSearchSuggestionsQuery $query): JsonResponse
    {
        $data = $request->validated();
        $suggestions = $query->getSearchSuggestions($data['q'] ?? '', $data['store'] ?? null);

        return response()->json(['data' => (new SearchSuggestionsResource($suggestions))->resolve($request)]);
    }
}

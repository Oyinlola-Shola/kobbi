<?php

declare(strict_types=1);

namespace App\Services\Search\Queries;

use App\Models\Product;

final class GetSearchResultsQuery
{
    public function getSearchResults(string $query, ?string $storeId, int $page, int $perPage): array
    {
        // Placeholder: return empty results.
        return [
            'products' => [],
            'total' => 0,
            'currentPage' => $page,
            'perPage' => $perPage,
        ];
    }
}

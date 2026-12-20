<?php

declare(strict_types=1);

namespace App\Services\Search\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;

final readonly class GetSearchSuggestionsQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $repository)
    {
    }

    public function getSearchSuggestions(string $query, ?string $storeSlug): array
    {
        return $this->repository->searchSuggestions($query, $storeSlug);
    }
}

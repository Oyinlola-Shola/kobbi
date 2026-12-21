<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\MarketplaceSuggestionRepositoryInterface;

final readonly class GetMarketplaceSearchSuggestionsQuery
{
    public function __construct(private MarketplaceSuggestionRepositoryInterface $suggestions) {}

    public function getMarketplaceSearchSuggestions(string $query, ?string $storeSlug): array
    {
        return $this->suggestions->getMarketplaceSearchSuggestions($query, $storeSlug);
    }
}

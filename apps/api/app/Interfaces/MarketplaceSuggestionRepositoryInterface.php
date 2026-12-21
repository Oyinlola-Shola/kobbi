<?php

declare(strict_types=1);

namespace App\Interfaces;

interface MarketplaceSuggestionRepositoryInterface
{
    public function getMarketplaceSearchSuggestions(string $query, ?string $storeSlug): array;
}

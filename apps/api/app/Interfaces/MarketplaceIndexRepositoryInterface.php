<?php

declare(strict_types=1);

namespace App\Interfaces;

interface MarketplaceIndexRepositoryInterface
{
    public function getTrendingMarketplaceStoreSlugs(): array;

    public function getMarketplaceCategory(string $slug): object;

    public function getMarketplaceIndex(): array;

    public function getMarketplaceCategories(): array;
}

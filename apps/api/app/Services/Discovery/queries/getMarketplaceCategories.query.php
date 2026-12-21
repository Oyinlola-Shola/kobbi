<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Constants\MarketplaceCache;
use App\Interfaces\MarketplaceIndexRepositoryInterface;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

final readonly class GetMarketplaceCategoriesQuery
{
    public function __construct(private MarketplaceIndexRepositoryInterface $repository, private CacheRepository $cache) {}

    public function getMarketplaceCategories(): array
    {
        return $this->cache->remember(MarketplaceCache::CATEGORIES_KEY, MarketplaceCache::CATEGORIES_TTL_SECONDS,
            fn (): array => $this->repository->getMarketplaceCategories());
    }
}

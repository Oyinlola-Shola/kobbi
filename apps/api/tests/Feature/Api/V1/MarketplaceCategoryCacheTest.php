<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Constants\MarketplaceCache;
use App\Interfaces\MarketplaceIndexRepositoryInterface;
use App\Services\Discovery\Queries\GetMarketplaceCategoriesQuery;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class MarketplaceCategoryCacheTest extends TestCase
{
    public function test_public_categories_are_cached_until_expiry_or_invalidation(): void
    {
        config(['cache.default' => 'array']);
        Cache::forget(MarketplaceCache::CATEGORIES_KEY);
        $repository = $this->mock(MarketplaceIndexRepositoryInterface::class);
        $repository->shouldReceive('getMarketplaceCategories')->twice()->andReturn([['slug' => 'bags']], [['slug' => 'books']]);
        $query = app(GetMarketplaceCategoriesQuery::class);
        $this->assertSame([['slug' => 'bags']], $query->getMarketplaceCategories());
        $this->assertSame([['slug' => 'bags']], $query->getMarketplaceCategories());
        $this->travel(MarketplaceCache::CATEGORIES_TTL_SECONDS + 1)->seconds();
        $this->assertSame([['slug' => 'books']], $query->getMarketplaceCategories());
    }
}

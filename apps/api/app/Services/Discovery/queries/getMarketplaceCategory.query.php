<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\MarketplaceIndexRepositoryInterface;

final readonly class GetMarketplaceCategoryQuery
{
    public function __construct(private MarketplaceIndexRepositoryInterface $repository) {}

    public function getMarketplaceCategory(string $slug): object
    {
        return $this->repository->getMarketplaceCategory($slug);
    }
}

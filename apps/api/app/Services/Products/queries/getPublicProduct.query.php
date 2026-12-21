<?php

declare(strict_types=1);

namespace App\Services\Products\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;

final readonly class GetPublicProductQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $repository)
    {
    }

    public function getPublicProduct(string $storeSlug, string $productSlug): array
    {
        return $this->repository->getPublicProduct($storeSlug, $productSlug);
    }
}

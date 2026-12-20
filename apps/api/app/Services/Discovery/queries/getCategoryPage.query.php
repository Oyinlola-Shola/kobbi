<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;

final readonly class GetCategoryPageQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $repository)
    {
    }

    public function getCategoryPage(string $slug): array
    {
        return $this->repository->getCategoryPage($slug);
    }
}

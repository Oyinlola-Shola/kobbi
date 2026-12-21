<?php

declare(strict_types=1);

namespace App\Services\Categories\Queries;

use App\Constants\CatalogueRouteConstants;
use App\Interfaces\CatalogueTaxonomyRepositoryInterface;

final readonly class ListCategoriesQuery
{
    public function __construct(private CatalogueTaxonomyRepositoryInterface $repository)
    {
    }

    public function listCategories(): array
    {
        return $this->repository->listActiveCategories();
    }

    public function listCategoryNavigation(): array
    {
        return array_map(static fn (array $category): array => $category + [
            'href' => CatalogueRouteConstants::CATEGORY_PATH.$category['slug'],
            'thumbnailUrl' => null,
            'isCampaign' => false,
            'tileColor' => null,
        ], $this->repository->listActiveCategories());
    }
}

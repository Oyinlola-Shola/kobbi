<?php

declare(strict_types=1);

namespace App\Services\Categories\Queries;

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
}

<?php

declare(strict_types=1);

namespace App\Services\Brands\Queries;

use App\Interfaces\CatalogueTaxonomyRepositoryInterface;

final readonly class ListBrandsQuery
{
    public function __construct(private CatalogueTaxonomyRepositoryInterface $repository)
    {
    }

    public function listBrands(): array
    {
        return $this->repository->listActiveBrands();
    }
}

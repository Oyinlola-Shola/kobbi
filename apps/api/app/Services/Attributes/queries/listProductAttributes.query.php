<?php

declare(strict_types=1);

namespace App\Services\Attributes\Queries;

use App\Interfaces\CatalogueTaxonomyRepositoryInterface;

final readonly class ListProductAttributesQuery
{
    public function __construct(private CatalogueTaxonomyRepositoryInterface $repository)
    {
    }

    public function listProductAttributes(): array
    {
        return $this->repository->listAttributes();
    }
}

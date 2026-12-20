<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;

final readonly class GetCatalogIndexQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $repository)
    {
    }

    public function getCatalogIndex(): array
    {
        return $this->repository->getCatalogIndex();
    }
}

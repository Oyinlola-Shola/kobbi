<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;

final readonly class GetPublicStoreQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $repository)
    {
    }

    public function getPublicStore(string $slug): array
    {
        return $this->repository->getPublicStore($slug);
    }
}

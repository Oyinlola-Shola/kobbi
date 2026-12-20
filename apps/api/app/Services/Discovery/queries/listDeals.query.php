<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListDealsQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $repository)
    {
    }

    public function listDeals(): Collection
    {
        return $this->repository->listDeals();
    }
}

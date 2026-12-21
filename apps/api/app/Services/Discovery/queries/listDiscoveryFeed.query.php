<?php

declare(strict_types=1);

namespace App\Services\Discovery\Queries;

use App\Interfaces\PublicCatalogueRepositoryInterface;
use Illuminate\Pagination\CursorPaginator;

final readonly class ListDiscoveryFeedQuery
{
    public function __construct(private PublicCatalogueRepositoryInterface $catalogue)
    {
    }

    public function listDiscoveryFeed(?string $userId, int $perPage): CursorPaginator
    {
        return $this->catalogue->paginateDiscoveryFeed($userId, $perPage);
    }
}

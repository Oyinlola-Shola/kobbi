<?php

declare(strict_types=1);

namespace App\Services\Discovery\Commands;

use App\Interfaces\DiscoveryPersonalizationRepositoryInterface;

final readonly class RecordDiscoverySearchCommand
{
    public function __construct(private DiscoveryPersonalizationRepositoryInterface $repository)
    {
    }

    public function recordDiscoverySearch(string $userId, string $term): void
    {
        $this->repository->recordSearch($userId, $term);
    }
}

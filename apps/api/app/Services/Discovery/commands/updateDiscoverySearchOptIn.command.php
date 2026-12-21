<?php

declare(strict_types=1);

namespace App\Services\Discovery\Commands;

use App\Interfaces\DiscoveryPersonalizationRepositoryInterface;

final readonly class UpdateDiscoverySearchOptInCommand
{
    public function __construct(private DiscoveryPersonalizationRepositoryInterface $repository)
    {
    }

    public function updateDiscoverySearchOptIn(string $userId, bool $optIn): void
    {
        $this->repository->updateSearchOptIn($userId, $optIn);
    }
}

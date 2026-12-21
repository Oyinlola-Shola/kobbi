<?php

declare(strict_types=1);

namespace App\Services\Discovery\Commands;

use App\Interfaces\DiscoveryPersonalizationRepositoryInterface;

final readonly class SetDiscoveryStoreFollowCommand
{
    public function __construct(private DiscoveryPersonalizationRepositoryInterface $repository)
    {
    }

    public function setDiscoveryStoreFollow(string $userId, string $storeSlug, bool $following): void
    {
        $this->repository->setStoreFollow($userId, $storeSlug, $following);
    }
}

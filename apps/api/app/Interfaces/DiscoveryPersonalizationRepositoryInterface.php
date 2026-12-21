<?php

declare(strict_types=1);

namespace App\Interfaces;

interface DiscoveryPersonalizationRepositoryInterface
{
    public function updateSearchOptIn(string $userId, bool $optIn): void;

    public function setStoreFollow(string $userId, string $storeSlug, bool $following): void;

    public function recordSearch(string $userId, string $term): void;
}

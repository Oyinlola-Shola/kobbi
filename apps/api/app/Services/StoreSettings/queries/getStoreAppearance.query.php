<?php

declare(strict_types=1);

namespace App\Services\StoreSettings\Queries;

use App\Interfaces\StoreRepositoryInterface;

final readonly class GetStoreAppearanceQuery
{
    public function __construct(private StoreRepositoryInterface $stores) {}

    public function getStoreAppearance(string $storeId): array
    {
        return $this->stores->getStoreAppearance($storeId);
    }
}

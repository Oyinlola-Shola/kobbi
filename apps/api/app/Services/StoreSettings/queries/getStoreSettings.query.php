<?php

declare(strict_types=1);

namespace App\Services\StoreSettings\Queries;

use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;

final readonly class GetStoreSettingsQuery
{
    public function __construct(private StoreRepositoryInterface $stores) {}

    public function getStoreSettings(string $storeId): Store
    {
        return $this->stores->getStoreSettings($storeId) ?? abort(404);
    }
}

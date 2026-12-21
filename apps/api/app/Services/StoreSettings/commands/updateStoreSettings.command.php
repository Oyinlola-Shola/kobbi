<?php

declare(strict_types=1);

namespace App\Services\StoreSettings\Commands;

use App\Interfaces\StoreRepositoryInterface;
use App\Models\Store;

final readonly class UpdateStoreSettingsCommand
{
    public function __construct(private StoreRepositoryInterface $stores) {}

    public function updateStoreSettings(string $storeId, array $settings): Store
    {
        return $this->stores->updateStoreSettings($storeId, $settings);
    }
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\StoreColorTheme;
use App\Enums\StoreThemeTemplate;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\Dtos\CreateStoreData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StoreRepositoryInterface
{
    public function getMarketplaceStore(string $slug): Store;

    public function getMarketplaceStores(): LengthAwarePaginator;

    public function createStoreApplication(User $owner, CreateStoreData $createStoreData): Store;

    public function listActiveOwnerStores(User $owner): Collection;

    public function getStoreSettings(string $storeId): ?Store;

    public function updateStoreSettings(string $storeId, array $settings): Store;

    public function getStoreAppearance(string $storeId): array;

    public function updateStoreAppearance(string $storeId, StoreThemeTemplate $template, StoreColorTheme $color): array;
}

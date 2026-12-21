<?php

declare(strict_types=1);

namespace App\Services\StoreSettings\Commands;

use App\Enums\StoreColorTheme;
use App\Enums\StoreThemeTemplate;
use App\Interfaces\StoreRepositoryInterface;

final readonly class UpdateStoreAppearanceCommand
{
    public function __construct(private StoreRepositoryInterface $stores) {}

    public function updateStoreAppearance(string $storeId, StoreThemeTemplate $template, StoreColorTheme $color): array
    {
        return $this->stores->updateStoreAppearance($storeId, $template, $color);
    }
}

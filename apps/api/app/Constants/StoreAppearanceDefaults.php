<?php

declare(strict_types=1);

namespace App\Constants;

use App\Enums\StoreColorTheme;
use App\Enums\StoreThemeTemplate;

final class StoreAppearanceDefaults
{
    public const StoreThemeTemplate THEME_TEMPLATE = StoreThemeTemplate::Classic;

    public const StoreColorTheme COLOR_THEME = StoreColorTheme::Rosewater;
}

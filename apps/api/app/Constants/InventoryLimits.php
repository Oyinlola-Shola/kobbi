<?php

declare(strict_types=1);

namespace App\Constants;

final class InventoryLimits
{
    public const int MAXIMUM_ADJUSTMENT = 1_000_000;

    public const int MAXIMUM_REASON_LENGTH = 255;

    public const string DEFAULT_VARIANT_NAME = 'Default';
}

<?php

declare(strict_types=1);

namespace App\Constants;

final class ProductLimits
{
    public const int MAXIMUM_NAME_LENGTH = 160;

    public const int MAXIMUM_DESCRIPTION_LENGTH = 10_000;

    public const int MAXIMUM_PRICE_MINOR = 9_000_000_000_000_000;
}

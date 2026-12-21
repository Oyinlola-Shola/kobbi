<?php

declare(strict_types=1);

namespace App\Constants;

final class MarketplaceSearchLimits
{
    public const int MINIMUM_QUERY_LENGTH = 2;

    public const int MAXIMUM_QUERY_LENGTH = 100;

    public const int MAXIMUM_SUGGESTIONS = 8;
}

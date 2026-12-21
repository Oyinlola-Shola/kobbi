<?php

declare(strict_types=1);

namespace App\Constants;

final class MarketplaceCache
{
    public const string CATEGORIES_KEY = 'marketplace:categories:v1';
    public const int CATEGORIES_TTL_SECONDS = 60;
}

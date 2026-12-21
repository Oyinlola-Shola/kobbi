<?php

declare(strict_types=1);

namespace App\Constants;

final class DiscoveryFeedLimits
{
    public const int FOLLOW_SCORE = 2;

    public const int SEARCH_SCORE = 1;

    public const int DEFAULT_PAGE_SIZE = 20;

    public const int MAXIMUM_PAGE_SIZE = 50;

    public const int SEARCH_RETENTION_DAYS = 30;

    public const int MAXIMUM_SEARCH_ACTIVITIES = 20;

    public const int MINIMUM_SEARCH_LENGTH = 2;
}

<?php

declare(strict_types=1);

namespace App\Constants;

final class PaginationLimits
{
    public const int MINIMUM_PER_PAGE = 1;

    public const int DEFAULT_PER_PAGE = 25;

    public const int MAXIMUM_PER_PAGE = 100;
}

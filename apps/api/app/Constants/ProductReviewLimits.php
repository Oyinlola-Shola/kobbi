<?php

declare(strict_types=1);

namespace App\Constants;

final class ProductReviewLimits
{
    public const int MINIMUM_RATING = 1;
    public const int MAXIMUM_RATING = 5;
    public const int MAXIMUM_BODY_LENGTH = 2000;
    public const int PAGE_SIZE = 25;
}

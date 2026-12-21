<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductReviewStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';
}

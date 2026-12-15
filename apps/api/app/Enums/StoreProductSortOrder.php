<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreProductSortOrder: string
{
    case Featured = 'featured';
    case Newest = 'newest';
    case PriceAscending = 'priceAscending';
    case PriceDescending = 'priceDescending';
}

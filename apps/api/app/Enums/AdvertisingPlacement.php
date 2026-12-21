<?php

declare(strict_types=1);

namespace App\Enums;

enum AdvertisingPlacement: string
{
    case Discovery = 'discovery';
    case Search = 'search';
    case ProductPage = 'product_page';
}

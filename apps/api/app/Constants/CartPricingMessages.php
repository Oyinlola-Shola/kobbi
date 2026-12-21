<?php

declare(strict_types=1);

namespace App\Constants;

final class CartPricingMessages
{
    public const string PRODUCT_UNAVAILABLE = 'A product is unavailable.';

    public const string INSUFFICIENT_STOCK = 'A requested quantity exceeds available stock.';

    public const string CURRENCY_MISMATCH = 'A store cart must use one currency.';

    public const string AMOUNT_TOO_LARGE = 'The requested amount is too large.';
}

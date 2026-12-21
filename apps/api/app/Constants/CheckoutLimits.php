<?php

declare(strict_types=1);

namespace App\Constants;

final class CheckoutLimits
{
    public const int MINIMUM_IDEMPOTENCY_KEY_LENGTH = 16;

    public const int MAXIMUM_IDEMPOTENCY_KEY_LENGTH = 128;
}

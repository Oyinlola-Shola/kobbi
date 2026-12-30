<?php

declare(strict_types=1);

namespace App\Constants;

final class MaintenanceLimits
{
    public const int ESCROW_BALANCE_MAXIMUM_AGE_MINUTES = 10;

    public const int MAXIMUM_PAYMENT_EVENT_ATTEMPTS = 30;

    public const int MINIMUM_BATCH_SIZE = 1;

    public const int DEFAULT_BATCH_SIZE = 100;

    public const int MAXIMUM_BATCH_SIZE = 500;
}

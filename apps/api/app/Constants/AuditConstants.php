<?php

declare(strict_types=1);

namespace App\Constants;

final class AuditConstants
{
    public const int MINIMUM_REASON_LENGTH = 5;

    public const int MAXIMUM_REASON_LENGTH = 500;

    public const int MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH = 240;
}

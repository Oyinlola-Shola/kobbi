<?php

declare(strict_types=1);

namespace App\Constants;

final class PaymentProviderConstants
{
    public const string BACHS_PROVIDER_NAME = 'bachs';

    public const int WEBHOOK_REQUESTS_PER_MINUTE = 60;

    public const int MAXIMUM_WEBHOOK_BYTES = 1_048_576;

    public const string CONNECTION_FAILED_ERROR_CODE = 'CONNECTION_FAILED';
}

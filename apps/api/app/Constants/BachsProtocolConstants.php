<?php

declare(strict_types=1);

namespace App\Constants;

final class BachsProtocolConstants
{
    public const array STORE_CAPABILITIES = [
        'ngn_card_payments', 'ngn_bank_transfer_payments', 'ngn_virtual_accounts',
    ];

    public const array SELLING_CAPABILITIES = ['ngn_card_payments', 'ngn_bank_transfer_payments', 'payouts'];

    public const string STORE_CURRENCY = 'NGN';

    public const int IDEMPOTENCY_WINDOW_HOURS = 24;

    public const string MANUAL_PAYOUT_INTERVAL = 'manual';

    public const string ACTIVE_CAPABILITY_STATUS = 'active';

    public const array MINOR_UNITS_PER_MAJOR_UNIT_BY_CURRENCY = ['NGN' => 100, 'USD' => 100];

    public const array SUCCESSFUL_PAYMENT_STATUSES = ['succeeded'];

    public const string SIGNATURE_VERSION_TWO_HEADER = 'x-bachs-signature-v2';

    public const string SIGNATURE_HEADER = 'x-bachs-signature';

    public const string TIMESTAMP_HEADER = 'x-bachs-timestamp';

    public const string INSUFFICIENT_BALANCE_ERROR_CODE = 'INSUFFICIENT_BALANCE';

    public const string TRANSFER_TO_ACTING_ACCOUNT_PARENT = 'self';
}

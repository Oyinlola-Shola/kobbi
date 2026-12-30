<?php

declare(strict_types=1);

namespace App\Utils;

final class ConnectedAccountSafety
{
    public static function hasRequiredControls(array $account, string $reference): bool
    {
        return ($account['id'] ?? null) === $reference
            && data_get($account, 'responsibilities.losses.collector') === 'platform'
            && data_get($account, 'responsibilities.fees.collector') === 'platform'
            && data_get($account, 'dashboard_features.payout_schedule') === false
            && data_get($account, 'dashboard_features.manual_payouts') === false
            && data_get($account, 'dashboard_features.change_payout_destination') === false
            && data_get($account, 'dashboard_features.refunds') === false;
    }
}

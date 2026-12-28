<?php

declare(strict_types=1);

namespace Tests\Unit\Utils;

use App\Utils\ConnectedAccountSafety;
use PHPUnit\Framework\TestCase;

final class ConnectedAccountSafetyTest extends TestCase
{
    public function test_all_money_controls_must_be_explicitly_disabled(): void
    {
        $account = [
            'id' => 'acct_store',
            'responsibilities' => ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']],
            'dashboard_features' => [
                'payout_schedule' => false,
                'manual_payouts' => false,
                'change_payout_destination' => false,
                'refunds' => false,
            ],
        ];

        self::assertTrue(ConnectedAccountSafety::hasRequiredControls($account, 'acct_store'));
        self::assertFalse(ConnectedAccountSafety::hasRequiredControls($account, 'acct_other'));

        foreach (array_keys($account['dashboard_features']) as $feature) {
            $unsafe = $account;
            $unsafe['dashboard_features'][$feature] = true;
            self::assertFalse(ConnectedAccountSafety::hasRequiredControls($unsafe, 'acct_store'));
            unset($unsafe['dashboard_features'][$feature]);
            self::assertFalse(ConnectedAccountSafety::hasRequiredControls($unsafe, 'acct_store'));
        }
    }
}

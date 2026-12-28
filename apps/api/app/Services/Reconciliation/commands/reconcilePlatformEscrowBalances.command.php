<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Commands;

use App\Configs\PaymentConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Enums\PlatformEscrowCoverage;
use App\Interfaces\PlatformBalanceProviderInterface;
use App\Interfaces\PlatformEscrowBalanceRepositoryInterface;
use Throwable;

final readonly class ReconcilePlatformEscrowBalancesCommand
{
    public function __construct(private PaymentConfiguration $configuration, private PlatformBalanceProviderInterface $provider,
        private PlatformEscrowBalanceRepositoryInterface $balances) {}

    public function reconcilePlatformEscrowBalances(): int
    {
        $account = $this->configuration->getBachsPlatformAccountReference();
        if ($account === null) {
            return 0;
        }
        $held = $this->balances->heldAmounts();
        $held[BachsProtocolConstants::STORE_CURRENCY] ??= 0;
        try {
            $balances = $this->provider->platformBalances($account);
        } catch (Throwable $exception) {
            foreach ($held as $currency => $amount) {
                $this->balances->record($currency, $amount, null, null, null, PlatformEscrowCoverage::Unavailable->value);
            }
            report($exception);

            return count($held);
        }
        $hasNegativeBalance = false;
        foreach ($balances as $balance) {
            if ($balance->available->amountInMinorUnits < 0 || $balance->pending->amountInMinorUnits < 0
                || $balance->reserve->amountInMinorUnits < 0) {
                $hasNegativeBalance = true;
            }
        }
        foreach ($held as $currency => $amount) {
            $balance = $balances[$currency] ?? null;
            if ($balance === null) {
                $this->balances->record($currency, $amount, null, null, null, PlatformEscrowCoverage::Unavailable->value);

                continue;
            }
            $available = $balance->available->amountInMinorUnits;
            $pending = $balance->pending->amountInMinorUnits;
            $reserve = $balance->reserve->amountInMinorUnits;
            $status = match (true) {
                $hasNegativeBalance || $available + $pending + $reserve < $amount => PlatformEscrowCoverage::Shortfall,
                $available < $amount => PlatformEscrowCoverage::Settling,
                default => PlatformEscrowCoverage::Covered,
            };
            $this->balances->record($currency, $amount, $available, $pending, $reserve, $status->value);
        }

        return count($held);
    }
}

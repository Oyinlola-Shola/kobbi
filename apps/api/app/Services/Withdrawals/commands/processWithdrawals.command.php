<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Commands;

use App\Configs\WithdrawalConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\WithdrawalRepositoryInterface;
use App\Types\Money;
use App\Utils\ConnectedAccountSafety;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class ProcessWithdrawalsCommand
{
    public function __construct(
        private WithdrawalRepositoryInterface $withdrawals,
        private PayoutProviderInterface $payouts,
        private ConnectedAccountProviderInterface $accounts,
        private WithdrawalConfiguration $configuration,
    ) {}

    public function processWithdrawals(): int
    {
        $reserve = $this->configuration->getExecutionFeeReserve();
        if ($reserve <= 0) {
            return 0;
        }
        $afterId = null;
        $processed = 0;
        do {
            $candidates = $this->withdrawals->getWithdrawalExecutionCandidates($afterId);
            foreach ($candidates as $candidate) {
                $afterId = $candidate->id;
                try {
                    if (is_string($candidate->provider_account_reference) && $candidate->provider_account_reference !== ''
                        && $this->withdrawals->prepareWithdrawalExecution($candidate->store_id, $candidate->id,
                            $candidate->provider_account_reference, $reserve)) {
                        $this->withdrawals->withWithdrawalExecutionLock($candidate->store_id, $candidate->id,
                            function (object $withdrawal, bool $blocked) use (&$processed): void {
                                if ($this->processWithdrawal($withdrawal, $blocked)) {
                                    $processed++;
                                }
                            });
                    }
                } catch (Throwable $exception) {
                    Log::warning('Withdrawal execution deferred.', ['withdrawalId' => $candidate->id, 'exceptionType' => $exception::class]);
                }
            }
        } while ($candidates !== []);

        return $processed;
    }

    private function processWithdrawal(object $withdrawal, bool $blocked): bool
    {
        $account = $withdrawal->provider_account_reference;
        $data = new ConnectedAccountPayoutData($withdrawal->id, $account, $withdrawal->destination_reference,
            Money::fromMinorUnits((int) $withdrawal->amount_minor, $withdrawal->currency), 'Kobbi withdrawal');
        $payout = $this->payouts->findConnectedAccountPayout($data);
        if ($payout === null) {
            if ($blocked || $withdrawal->provider_payout_reference !== null || ! $this->canSend($account, $withdrawal, $data)) {
                return false;
            }
            $payout = $this->payouts->createConnectedAccountPayout($data);
        }
        $this->withdrawals->recordWithdrawalExecution($withdrawal->store_id, $withdrawal->id, $payout);

        return true;
    }

    private function canSend(string $account, object $withdrawal, ConnectedAccountPayoutData $data): bool
    {
        $status = $this->accounts->getStoreAccountStatus($account);
        $schedule = $this->accounts->getStorePayoutSchedule($account);
        $destination = $this->payouts->getConnectedAccountPayoutDestination($account, $data->providerPayoutDestinationReference);

        return ConnectedAccountSafety::hasRequiredControls($status, $account)
            && data_get($status, 'capabilities.payouts.status') === 'active'
            && $withdrawal->currency === BachsProtocolConstants::STORE_CURRENCY
            && data_get($schedule, 'schedule_by_currency.'.$withdrawal->currency.'.interval') === 'manual'
            && ($destination['id'] ?? null) === $data->providerPayoutDestinationReference
            && ($destination['status'] ?? null) === 'approved' && ($destination['is_usable'] ?? false) === true
            && ($destination['currency'] ?? null) === $withdrawal->currency;
    }
}

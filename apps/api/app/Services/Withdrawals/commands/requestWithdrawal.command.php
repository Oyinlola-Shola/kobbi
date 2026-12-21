<?php

declare(strict_types=1);

namespace App\Services\Withdrawals\Commands;

use App\Configs\WithdrawalConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Enums\StoreAccountProvisioningStatus;
use App\Errors\WithdrawalUnavailableException;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\WithdrawalRepositoryInterface;

final readonly class RequestWithdrawalCommand
{
    public function __construct(
        private WithdrawalRepositoryInterface $withdrawals,
        private StoreConnectedAccountRepositoryInterface $accounts,
        private PayoutProviderInterface $provider,
        private WithdrawalConfiguration $configuration,
    ) {}

    public function requestWithdrawal(string $storeId, string $userId, string $destination, int $amount, string $key): array
    {
        $limits = $this->configuration->getLimits();
        $account = $this->accounts->findForStore($storeId);
        if ($account?->provisioning_status !== StoreAccountProvisioningStatus::Provisioned || ! $account->provider_account_reference) {
            throw new WithdrawalUnavailableException;
        }
        $details = $this->provider->getConnectedAccountPayoutDestination($account->provider_account_reference, $destination);
        if (($details['id'] ?? null) !== $destination || ($details['status'] ?? null) !== 'approved'
            || ($details['is_usable'] ?? false) !== true || ($details['currency'] ?? null) !== BachsProtocolConstants::STORE_CURRENCY) {
            throw new WithdrawalUnavailableException;
        }

        return $this->withdrawals->requestWithdrawal($storeId, $userId, $destination, $amount,
            BachsProtocolConstants::STORE_CURRENCY, hash('sha256', $key), $limits);
    }
}

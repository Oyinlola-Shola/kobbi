<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Queries;

use App\Constants\BachsProtocolConstants;
use App\Configs\CommerceConfiguration;
use App\Configs\StoreBillingConfiguration;
use App\Enums\StorePublicationStatus;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use App\Interfaces\PlatformEscrowBalanceRepositoryInterface;
use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Models\User;
use App\Utils\ConnectedAccountSafety;

final readonly class GetSellerVerificationQuery
{
    public function __construct(
        private StoreConnectedAccountRepositoryInterface $accounts,
        private ConnectedAccountProviderInterface $provider,
        private CommerceConfiguration $commerce,
        private PlatformRestrictionRepositoryInterface $restrictions,
        private PlatformEscrowBalanceRepositoryInterface $balances,
        private StoreBillingConfiguration $billing,
        private StoreOpeningPaymentRepositoryInterface $openingPayments,
        private StoreSubscriptionRepositoryInterface $subscriptions,
    ) {
    }

    public function getSellerVerification(string $storeId, User $owner): array
    {
        $store = $this->accounts->findOwnedStore($storeId, $owner);
        $account = $this->accounts->findForStore($storeId);
        $reference = $account?->provider_account_reference;
        $result = [
            'provisioningStatus' => $account?->provisioning_status->value ?? 'not_started',
            'capabilities' => [],
            'manualPayoutsConfirmed' => false,
            'providerReady' => false,
            'platformEscrowReady' => false,
            'platformBalanceFunded' => false,
            'canSell' => false,
            'sellingBlockers' => [],
        ];

        if (! is_string($reference) || $reference === '') {
            return $this->evaluate($result, $storeId, $store->publication_status);
        }

        $providerAccount = $this->provider->getStoreAccountStatus($reference);

        if (($providerAccount['id'] ?? null) !== $reference || ! is_array($providerAccount['capabilities'] ?? null)) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'invalid account status');
        }

        $schedule = $this->provider->getStorePayoutSchedule($reference);
        $result['manualPayoutsConfirmed'] = data_get(
            $schedule, 'schedule_by_currency.'.BachsProtocolConstants::STORE_CURRENCY.'.interval',
        ) === BachsProtocolConstants::MANUAL_PAYOUT_INTERVAL;

        foreach (['payouts', 'platform_transfers'] as $capability) {
            $status = data_get($providerAccount, 'capabilities.'.$capability.'.status');
            $result['capabilities'][$capability] = is_string($status) ? $status : null;
        }

        $platformSchedule = $this->provider->getPlatformPayoutSchedule();
        $result['platformEscrowReady'] = data_get(
            $platformSchedule, 'schedule_by_currency.'.BachsProtocolConstants::STORE_CURRENCY.'.interval',
        ) === BachsProtocolConstants::MANUAL_PAYOUT_INTERVAL;

        $result['platformBalanceFunded'] = $this->balances->isRecentlyFunded(BachsProtocolConstants::STORE_CURRENCY);
        $result['providerReady'] = $result['platformEscrowReady'] && $result['manualPayoutsConfirmed']
            && ! in_array(null, $result['capabilities'], true)
            && count(array_unique($result['capabilities'])) === 1
            && reset($result['capabilities']) === BachsProtocolConstants::ACTIVE_CAPABILITY_STATUS
            && ConnectedAccountSafety::hasRequiredControls($providerAccount, $reference);

        return $this->evaluate($result, $storeId, $store->publication_status);
    }

    private function evaluate(array $result, string $storeId, StorePublicationStatus $status): array
    {
        $blockers = [];
        if ($this->billing->subscriptionRequired() && ! $this->subscriptions->isActive($storeId)) {
            $blockers[] = 'store_subscription_inactive';
        }
        if ($this->billing->openingFeeMinor() > 0 && ! $this->openingPayments->isPaid($storeId)) {
            $blockers[] = 'store_opening_fee_unpaid';
        }
        if ($status !== StorePublicationStatus::Published) {
            $blockers[] = 'store_not_published';
        }
        if ($this->restrictions->isStoreRestricted($storeId)) {
            $blockers[] = 'store_restricted';
        }
        if (! $this->accounts->hasApprovedVerification($storeId)) {
            $blockers[] = 'verification_not_approved';
        }
        if (! $result['providerReady']) {
            $blockers[] = 'provider_not_ready';
        }
        if (! $result['platformBalanceFunded']) {
            $blockers[] = 'platform_escrow_balance_unverified';
        }
        if (! $this->commerce->paymentCollectionEnabled()) {
            $blockers[] = 'payment_collection_disabled';
        }
        if (! $this->commerce->financialWorkflowsVerified()) {
            $blockers[] = 'financial_workflows_not_ready';
        }
        $result['sellingBlockers'] = $blockers;
        $result['canSell'] = $blockers === [];

        return $result;
    }
}

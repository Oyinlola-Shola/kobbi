<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Queries;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Models\User;
use App\Utils\ConnectedAccountSafety;

final readonly class GetSellerVerificationQuery
{
    public function __construct(
        private StoreConnectedAccountRepositoryInterface $accounts,
        private ConnectedAccountProviderInterface $provider,
    ) {
    }

    public function getSellerVerification(string $storeId, User $owner): array
    {
        $this->accounts->findOwnedStore($storeId, $owner);
        $account = $this->accounts->findForStore($storeId);
        $reference = $account?->provider_account_reference;
        $result = [
            'provisioningStatus' => $account?->provisioning_status->value ?? 'not_started',
            'capabilities' => [],
            'manualPayoutsConfirmed' => false,
            'providerReady' => false,
            'canSell' => false,
        ];

        if (! is_string($reference) || $reference === '') {
            return $result;
        }

        $providerAccount = $this->provider->getStoreAccountStatus($reference);

        if (($providerAccount['id'] ?? null) !== $reference || ! is_array($providerAccount['capabilities'] ?? null)) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'invalid account status');
        }

        $schedule = $this->provider->getStorePayoutSchedule($reference);
        $result['manualPayoutsConfirmed'] = data_get(
            $schedule, 'schedule_by_currency.'.BachsProtocolConstants::STORE_CURRENCY.'.interval',
        ) === BachsProtocolConstants::MANUAL_PAYOUT_INTERVAL;

        foreach (BachsProtocolConstants::SELLING_CAPABILITIES as $capability) {
            $status = data_get($providerAccount, 'capabilities.'.$capability.'.status');
            $result['capabilities'][$capability] = is_string($status) ? $status : null;
        }

        $result['providerReady'] = $result['manualPayoutsConfirmed']
            && ! in_array(null, $result['capabilities'], true)
            && count(array_unique($result['capabilities'])) === 1
            && reset($result['capabilities']) === BachsProtocolConstants::ACTIVE_CAPABILITY_STATUS
            && ConnectedAccountSafety::hasRequiredControls($providerAccount, $reference);

        return $result;
    }
}

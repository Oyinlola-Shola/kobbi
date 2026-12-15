<?php

declare(strict_types=1);

namespace App\Services\StoreVerification\Commands;

use App\Errors\ValidationErrorMessage;
use App\Configs\PaymentConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Constants\PaymentProviderConstants;
use App\Dtos\ConnectedAccounts\ConnectedAccountCreationData;
use App\Dtos\ConnectedAccounts\ConnectedAccountOnboardingLink;
use App\Errors\PaymentProviderNotConfiguredException;
use App\Errors\StoreAccountConfigurationUnsafeException;
use App\Errors\StorePayoutScheduleNotManualException;
use App\Errors\StoreAccountProvisioningUnresolvedException;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Models\User;
use App\Utils\ConnectedAccountSafety;
use Illuminate\Validation\ValidationException;

final readonly class StartSellerOnboardingCommand
{
    public function __construct(
        private StoreConnectedAccountRepositoryInterface $accounts,
        private ConnectedAccountProviderInterface $provider,
        private PaymentConfiguration $configuration,
    ) {
    }

    public function startSellerOnboarding(string $storeId, User $owner, string $country): ConnectedAccountOnboardingLink
    {
        $store = $this->accounts->findOwnedStore($storeId, $owner);
        $refreshUrl = $this->configuration->getBachsOnboardingUrl('refresh');
        $returnUrl = $this->configuration->getBachsOnboardingUrl('return');

        if ($this->configuration->getBachsSecretKey() === null) {
            throw new PaymentProviderNotConfiguredException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'BACHS_SECRET_KEY');
        }

        if ($this->accounts->claimProvisioning($store, $owner, $country)) {
            $claimed = $this->accounts->findForStore($storeId)
                ?? throw new StoreAccountProvisioningUnresolvedException();
            $created = $this->provider->createStoreConnectedAccount(
                new ConnectedAccountCreationData($storeId, $claimed->display_name, $claimed->contact_email, $claimed->country),
            );
            $this->accounts->recordProvisionedAccount($storeId, $created->storeConnectedAccountReference);
        }

        $account = $this->accounts->findForStore($storeId);

        if ($account !== null && $account->country !== $country) {
            throw ValidationException::withMessages(['country' => ValidationErrorMessage::THE_COUNTRY_MUST_MATCH_THE_ORIGINAL_ONBOARDING_REQUEST]);
        }

        $reference = $account?->provider_account_reference;

        if (! is_string($reference) || $reference === '') {
            throw new StoreAccountProvisioningUnresolvedException();
        }

        $schedule = $this->provider->getStorePayoutSchedule($reference);

        if (data_get($schedule, 'schedule_by_currency.'.BachsProtocolConstants::STORE_CURRENCY.'.interval') !== BachsProtocolConstants::MANUAL_PAYOUT_INTERVAL) {
            if (! $this->accounts->claimPayoutSetup($storeId)) {
                throw new StorePayoutScheduleNotManualException();
            }

            $this->provider->disableAutomaticPayoutsForStore($reference, [BachsProtocolConstants::STORE_CURRENCY]);
            $schedule = $this->provider->getStorePayoutSchedule($reference);

            if (data_get($schedule, 'schedule_by_currency.'.BachsProtocolConstants::STORE_CURRENCY.'.interval') !== BachsProtocolConstants::MANUAL_PAYOUT_INTERVAL) {
                throw new StorePayoutScheduleNotManualException();
            }
        } else {
            $this->accounts->claimPayoutSetup($storeId);
        }

        if (! ConnectedAccountSafety::hasRequiredControls($this->provider->getStoreAccountStatus($reference), $reference)) {
            throw new StoreAccountConfigurationUnsafeException();
        }

        return $this->provider->createStoreOnboardingLink($reference, $refreshUrl, $returnUrl);
    }
}

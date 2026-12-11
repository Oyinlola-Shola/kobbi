<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\ConnectedAccounts\ConnectedAccountCreationData;
use App\Dtos\ConnectedAccounts\ConnectedAccountOnboardingLink;
use App\Dtos\ConnectedAccounts\CreatedConnectedAccount;
use App\Interfaces\ConnectedAccountProviderInterface;
use Illuminate\Support\Str;

final readonly class BachsConnectedAccountProvider implements ConnectedAccountProviderInterface
{
    private const array STORE_CAPABILITIES = [
        'ngn_card_payments',
        'ngn_bank_transfer_payments',
        'ngn_virtual_accounts',
    ];

    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function createStoreConnectedAccount(ConnectedAccountCreationData $connectedAccountCreationData): CreatedConnectedAccount
    {
        $connectedAccount = $this->bachsApiClient->sendPostRequest('/v1/accounts', [
            'contact_email' => $connectedAccountCreationData->contactEmailAddress,
            'display_name' => $connectedAccountCreationData->storeDisplayName,
            'country' => $connectedAccountCreationData->countryCode,
            'dashboard' => 'express',
            'responsibilities' => [
                'losses' => ['collector' => 'platform'],
                'fees' => ['collector' => 'platform'],
            ],
            'capabilities' => array_fill_keys(self::STORE_CAPABILITIES, ['requested' => true]),
            'metadata' => ['kobbi_store_id' => $connectedAccountCreationData->storeId],
        ], 'kobbi-store-account-'.$connectedAccountCreationData->storeId);

        return new CreatedConnectedAccount($this->bachsResponseReader->readRequiredString($connectedAccount, 'id'));
    }

    public function createStoreOnboardingLink(
        string $storeConnectedAccountReference,
        string $refreshUrl,
        string $returnUrl,
    ): ConnectedAccountOnboardingLink {
        $onboardingLink = $this->bachsApiClient->sendPostRequest(
            '/v1/accounts/'.rawurlencode($storeConnectedAccountReference).'/account-links',
            ['type' => 'onboarding', 'refresh_url' => $refreshUrl, 'return_url' => $returnUrl],
            'kobbi-onboarding-link-'.Str::uuid()->toString(),
        );

        return new ConnectedAccountOnboardingLink(
            $this->bachsResponseReader->readRequiredString($onboardingLink, 'url'),
            $this->bachsResponseReader->readOptionalDateTime($onboardingLink, 'expires_at'),
        );
    }

    public function disableAutomaticPayoutsForStore(string $storeConnectedAccountReference, array $currencyCodes): void
    {
        $this->bachsApiClient->sendPostRequest(
            '/v1/balance_settings',
            ['schedule_by_currency' => array_fill_keys($currencyCodes, ['interval' => 'manual'])],
            'kobbi-manual-payouts-'.$storeConnectedAccountReference.'-'.implode('-', $currencyCodes),
            $storeConnectedAccountReference,
        );
    }
}

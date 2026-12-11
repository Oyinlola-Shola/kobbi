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
            'capabilities' => [
                'payouts' => ['requested' => true],
                'ngn_virtual_accounts' => ['requested' => true],
            ],
            'metadata' => ['kobbi_store_id' => $connectedAccountCreationData->storeId],
        ], 'kobbi-store-account-'.$connectedAccountCreationData->storeId);

        return new CreatedConnectedAccount($this->bachsResponseReader->readRequiredString($connectedAccount, 'id'));
    }

    public function createStoreOnboardingLink(
        string $providerConnectedAccountReference,
        string $refreshUrl,
        string $returnUrl,
    ): ConnectedAccountOnboardingLink {
        $onboardingLink = $this->bachsApiClient->sendPostRequest(
            '/v1/accounts/'.rawurlencode($providerConnectedAccountReference).'/account-links',
            ['type' => 'onboarding', 'refresh_url' => $refreshUrl, 'return_url' => $returnUrl],
            'kobbi-onboarding-link-'.Str::uuid()->toString(),
        );

        return new ConnectedAccountOnboardingLink(
            $this->bachsResponseReader->readRequiredString($onboardingLink, 'url'),
            $this->bachsResponseReader->readOptionalDateTime($onboardingLink, 'expires_at'),
        );
    }
}

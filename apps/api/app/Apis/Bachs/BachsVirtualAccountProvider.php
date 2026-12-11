<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Exceptions\PaymentProviderRequestFailedException;
use App\Interfaces\VirtualAccountProviderInterface;

final readonly class BachsVirtualAccountProvider implements VirtualAccountProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function provisionStoreVirtualAccount(VirtualAccountProvisioningData $virtualAccountProvisioningData): ProvisionedVirtualAccount
    {
        $virtualAccount = $this->bachsApiClient->sendPostRequest(
            '/v1/virtual-accounts',
            array_filter([
                'currency' => $virtualAccountProvisioningData->currencyCode,
                'bank_code' => $virtualAccountProvisioningData->preferredBankCode,
            ], static fn (?string $requestValue): bool => $requestValue !== null),
            'kobbi-virtual-account-'.$virtualAccountProvisioningData->providerConnectedAccountReference.'-'.$virtualAccountProvisioningData->currencyCode,
            $virtualAccountProvisioningData->providerConnectedAccountReference,
        );

        return $this->mapVirtualAccount($virtualAccount);
    }

    public function getStoreVirtualAccount(string $providerConnectedAccountReference, string $currencyCode): ?ProvisionedVirtualAccount
    {
        try {
            $virtualAccount = $this->bachsApiClient->sendGetRequest(
                '/v1/virtual-accounts',
                ['currency' => $currencyCode],
                $providerConnectedAccountReference,
            );
        } catch (PaymentProviderRequestFailedException $requestFailedException) {
            if ($requestFailedException->providerHttpStatusCode === 404) {
                return null;
            }

            throw $requestFailedException;
        }

        return $this->mapVirtualAccount($virtualAccount);
    }

    private function mapVirtualAccount(array $virtualAccount): ProvisionedVirtualAccount
    {
        return new ProvisionedVirtualAccount(
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'id'),
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'currency'),
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'account_number'),
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'account_name'),
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'bank_name'),
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'bank_code'),
            $this->bachsResponseReader->readRequiredString($virtualAccount, 'status'),
        );
    }
}

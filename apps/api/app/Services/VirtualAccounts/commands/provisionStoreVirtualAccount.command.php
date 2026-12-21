<?php

declare(strict_types=1);

namespace App\Services\VirtualAccounts\Commands;

use App\Constants\BachsProtocolConstants;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Enums\StoreAccountProvisioningStatus;
use App\Errors\PaymentUnavailableException;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Utils\VirtualAccountResponse;

final readonly class ProvisionStoreVirtualAccountCommand
{
    public function __construct(private StoreConnectedAccountRepositoryInterface $accounts, private VirtualAccountProviderInterface $provider)
    {
    }

    public function provisionStoreVirtualAccount(string $storeId): array
    {
        $account = $this->accounts->findForStore($storeId);
        if ($account?->provisioning_status !== StoreAccountProvisioningStatus::Provisioned || ! $account->provider_account_reference) {
            throw new PaymentUnavailableException;
        }
        $result = $this->provider->provisionStoreVirtualAccount(new VirtualAccountProvisioningData(
            $account->provider_account_reference, BachsProtocolConstants::STORE_CURRENCY, null,
        ));

        return VirtualAccountResponse::fromAccount($result, true);
    }
}

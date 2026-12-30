<?php

declare(strict_types=1);

namespace App\Services\VirtualAccounts\Commands;

use App\Configs\CommerceConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Enums\StorePermission;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Errors\RequestConflictException;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Models\User;
use App\Services\VirtualAccounts\StoreVirtualAccountAccess;
use App\Services\VirtualAccounts\VirtualAccountPresentation;

final readonly class ProvisionStoreVirtualAccountCommand
{
    public function __construct(private StoreVirtualAccountAccess $access, private ConnectedAccountProviderInterface $accounts,
        private VirtualAccountProviderInterface $provider, private VirtualAccountPresentation $presentation, private CommerceConfiguration $configuration) {}

    public function provisionStoreVirtualAccount(User $actor, string $storeId): array
    {
        $reference = $this->access->reference($actor, $storeId, StorePermission::FinanceManage);
        if (! $this->configuration->virtualAccountsEnabled()) {
            throw new RequestConflictException();
        }
        $status = $this->accounts->getStoreAccountStatus($reference);
        if (($status['id'] ?? null) !== $reference || data_get($status, 'capabilities.ngn_virtual_accounts.status') !== BachsProtocolConstants::ACTIVE_CAPABILITY_STATUS) {
            throw new RequestConflictException();
        }
        $account = $this->provider->provisionStoreVirtualAccount(new VirtualAccountProvisioningData(
            $reference, BachsProtocolConstants::STORE_CURRENCY, null,
        ));
        if ($account->currencyCode !== BachsProtocolConstants::STORE_CURRENCY) {
            throw new PaymentProviderResponseInvalidException('bachs', 'unexpected virtual account currency');
        }

        return $this->presentation->present($account, false);
    }
}

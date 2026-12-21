<?php

declare(strict_types=1);

namespace App\Services\VirtualAccounts\Queries;

use App\Constants\BachsProtocolConstants;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Utils\VirtualAccountResponse;

final readonly class GetStoreVirtualAccountQuery
{
    public function __construct(private StoreConnectedAccountRepositoryInterface $accounts, private VirtualAccountProviderInterface $provider)
    {
    }

    public function getStoreVirtualAccount(string $storeId, bool $canManage): ?array
    {
        $reference = $this->accounts->findForStore($storeId)?->provider_account_reference;
        if (! is_string($reference) || $reference === '') {
            return null;
        }
        $account = $this->provider->getStoreVirtualAccount($reference, BachsProtocolConstants::STORE_CURRENCY);

        return $account === null ? null : VirtualAccountResponse::fromAccount($account, $canManage);
    }
}

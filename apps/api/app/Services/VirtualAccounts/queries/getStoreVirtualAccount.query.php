<?php

declare(strict_types=1);

namespace App\Services\VirtualAccounts\Queries;

use App\Constants\BachsProtocolConstants;
use App\Enums\StorePermission;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Models\User;
use App\Services\VirtualAccounts\StoreVirtualAccountAccess;
use App\Services\VirtualAccounts\VirtualAccountPresentation;

final readonly class GetStoreVirtualAccountQuery
{
    public function __construct(private StoreVirtualAccountAccess $access, private VirtualAccountProviderInterface $provider,
        private VirtualAccountPresentation $presentation) {}

    public function getStoreVirtualAccount(User $actor, string $storeId, bool $reveal): ?array
    {
        $reference = $this->access->reference($actor, $storeId, $reveal ? StorePermission::FinanceManage : StorePermission::FinanceView);
        $account = $this->provider->getStoreVirtualAccount($reference, BachsProtocolConstants::STORE_CURRENCY);

        if ($account !== null && $account->currencyCode !== BachsProtocolConstants::STORE_CURRENCY) {
            throw new PaymentProviderResponseInvalidException('bachs', 'unexpected virtual account currency');
        }

        return $account === null ? null : $this->presentation->present($account, $reveal);
    }
}

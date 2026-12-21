<?php

declare(strict_types=1);

namespace App\Utils;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;

final class VirtualAccountResponse
{
    public static function fromAccount(ProvisionedVirtualAccount $account, bool $canManage): array
    {
        return ['currency' => $account->currencyCode, 'accountNumber' => $canManage ? $account->accountNumber : '****'.substr($account->accountNumber, -4),
            'accountName' => $account->accountName, 'bankName' => $account->bankName, 'bankCode' => $account->bankCode,
            'status' => $account->providerAccountStatus];
    }
}

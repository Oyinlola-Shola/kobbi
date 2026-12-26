<?php

declare(strict_types=1);

namespace App\Services\VirtualAccounts;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;

final class VirtualAccountPresentation
{
    public function present(ProvisionedVirtualAccount $account, bool $reveal): array
    {
        return ['id' => $account->providerAccountReference, 'currency' => $account->currencyCode,
            'accountNumber' => $reveal ? $account->accountNumber : (strlen($account->accountNumber) > 4 ? str_repeat('*', strlen($account->accountNumber) - 4).substr($account->accountNumber, -4) : '****'),
            'accountName' => $account->accountName, 'bankName' => $account->bankName, 'bankCode' => $account->bankCode,
            'status' => $account->providerAccountStatus];
    }
}

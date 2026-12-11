<?php

declare(strict_types=1);

namespace App\Dtos\VirtualAccounts;

final readonly class ProvisionedVirtualAccount
{
    public function __construct(
        public string $providerAccountReference,
        public string $currencyCode,
        #[\SensitiveParameter]
        public string $accountNumber,
        public string $accountName,
        public string $bankName,
        public string $bankCode,
        public string $providerAccountStatus,
    ) {
    }
}

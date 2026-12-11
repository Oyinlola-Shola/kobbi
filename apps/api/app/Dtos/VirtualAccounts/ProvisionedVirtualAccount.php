<?php

declare(strict_types=1);

namespace App\Dtos\VirtualAccounts;

final readonly class ProvisionedVirtualAccount
{
    public function __construct(
        public string $providerAccountReference,
        #[\SensitiveParameter]
        public string $accountNumber,
        public string $bankName,
        public string $accountName,
        public string $providerAccountStatus,
    ) {
    }
}

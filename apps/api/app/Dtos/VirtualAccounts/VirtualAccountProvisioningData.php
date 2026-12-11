<?php

declare(strict_types=1);

namespace App\Dtos\VirtualAccounts;

final readonly class VirtualAccountProvisioningData
{
    public function __construct(
        public string $providerConnectedAccountReference,
        public string $currencyCode,
        public ?string $preferredBankCode,
    ) {
    }
}

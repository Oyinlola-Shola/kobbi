<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;

interface VirtualAccountProviderInterface
{
    public function provisionStoreVirtualAccount(VirtualAccountProvisioningData $virtualAccountProvisioningData): ProvisionedVirtualAccount;

    public function getStoreVirtualAccount(string $providerConnectedAccountReference, string $currencyCode): ?ProvisionedVirtualAccount;
}

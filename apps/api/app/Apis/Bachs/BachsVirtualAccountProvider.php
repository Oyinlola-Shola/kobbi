<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\VirtualAccounts\ProvisionedVirtualAccount;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Exceptions\PaymentProviderNotConfiguredException;
use App\Interfaces\VirtualAccountProviderInterface;

final class BachsVirtualAccountProvider implements VirtualAccountProviderInterface
{
    private const string PAYMENT_PROVIDER_NAME = 'bachs';

    public function provisionStoreVirtualAccount(VirtualAccountProvisioningData $virtualAccountProvisioningData): ProvisionedVirtualAccount
    {
        throw new PaymentProviderNotConfiguredException(self::PAYMENT_PROVIDER_NAME, 'virtual account provisioning');
    }

    public function deactivateStoreVirtualAccount(string $providerAccountReference): void
    {
        throw new PaymentProviderNotConfiguredException(self::PAYMENT_PROVIDER_NAME, 'virtual account deactivation');
    }
}

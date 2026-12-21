<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Configs\PaymentConfiguration;
use App\Errors\PaymentProviderNotConfiguredException;
use Tests\TestCase;

final class PaymentConfigurationTest extends TestCase
{
    public function test_full_value_commission_is_rejected(): void
    {
        config(['payments.commission_basis_points' => 10000]);
        $this->expectException(PaymentProviderNotConfiguredException::class);
        app(PaymentConfiguration::class)->getCommissionBasisPoints();
    }

    public function test_zero_commission_is_supported(): void
    {
        config(['payments.commission_basis_points' => 0]);
        $this->assertSame(0, app(PaymentConfiguration::class)->getCommissionBasisPoints());
    }
}

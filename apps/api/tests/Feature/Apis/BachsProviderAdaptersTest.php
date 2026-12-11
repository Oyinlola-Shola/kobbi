<?php

declare(strict_types=1);

namespace Tests\Feature\Apis;

use App\Dtos\Payments\PaymentInitializationData;
use App\Exceptions\PaymentProviderNotConfiguredException;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Dtos\VirtualAccounts\VirtualAccountProvisioningData;
use App\Types\Money;
use Tests\TestCase;

final class BachsProviderAdaptersTest extends TestCase
{
    public function test_webhook_signatures_are_rejected_until_the_documented_verification_is_implemented(): void
    {
        $paymentProvider = $this->app->make(PaymentProviderInterface::class);

        $this->assertSame('bachs', $paymentProvider->getPaymentProviderName());
        $this->assertFalse($paymentProvider->verifyWebhookSignature('{"status":"success"}', ['x-signature' => ['forged']]));
    }

    public function test_payment_initialization_fails_closed_without_an_official_integration(): void
    {
        $this->expectException(PaymentProviderNotConfiguredException::class);

        $this->app->make(PaymentProviderInterface::class)->initializePayment(new PaymentInitializationData(
            'kobbi-payment-reference',
            'order-id',
            'store-id',
            Money::fromMinorUnits(100_000, 'NGN'),
            'buyer@example.com',
            'https://kobbi.test/payments/callback',
        ));
    }

    public function test_virtual_account_provisioning_fails_closed_without_an_official_integration(): void
    {
        $this->expectException(PaymentProviderNotConfiguredException::class);

        $this->app->make(VirtualAccountProviderInterface::class)->provisionStoreVirtualAccount(
            new VirtualAccountProvisioningData('store-id', 'Alpha Fashion', 'kobbi-provisioning-reference'),
        );
    }

    public function test_provider_not_configured_errors_use_the_api_error_envelope(): void
    {
        $this->app['router']->get('/api/testing/payment-provider-not-configured', function (): void {
            throw new PaymentProviderNotConfiguredException('bachs', 'refunds');
        });

        $this->getJson('/api/testing/payment-provider-not-configured')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'PAYMENT_PROVIDER_NOT_CONFIGURED');
    }
}

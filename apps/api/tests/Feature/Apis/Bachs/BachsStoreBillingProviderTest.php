<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Interfaces\StoreBillingProviderInterface;
use App\Types\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsStoreBillingProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_test']);
        Http::preventStrayRequests();
    }

    public function test_opening_fee_is_a_platform_charge_without_a_marketplace_commission(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/checkout-sessions' => Http::response([
            'checkout_id' => 'chk_opening', 'checkout_url' => 'https://checkout.example/opening',
        ], 201)]);
        $result = app(StoreBillingProviderInterface::class)->initializePlatformPayment('opening-id',
            Money::fromMinorUnits(100000, 'NGN'), 'owner@example.com', 'https://example.com/success', 'https://example.com/cancel');
        $this->assertSame('chk_opening', $result->providerCheckoutReference);
        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('X-Account-Id')
            && $request->hasHeader('Idempotency-Key', 'kobbi-store-opening-opening-id')
            && $request['pricing']['amount'] === '1000.00' && $request['reference'] === 'opening-id'
            && ! isset($request['platform_fee']) && ! isset($request['transfer_data']));
    }

    public function test_verification_rejects_a_mismatched_payment_amount(): void
    {
        Http::fake([
            'sandbox-api.bachs.io/v1/checkout-sessions/chk_opening' => Http::response([
                'checkout_id' => 'chk_opening', 'reference' => 'opening-id', 'status' => 'completed',
                'payment_status' => 'succeeded', 'charge' => ['id' => 'ch_opening'],
            ]),
            'sandbox-api.bachs.io/v1/payments/ch_opening' => Http::response([
                'payment_id' => 'ch_opening', 'checkout_id' => 'chk_opening', 'reference' => 'opening-id',
                'status' => 'succeeded', 'amount' => '999.00', 'amount_paid' => '999.00', 'currency' => 'NGN',
                'fees' => ['amount' => '10.00', 'currency' => 'NGN'], 'fee_paid_by' => 'platform',
            ]),
        ]);
        $this->assertNull(app(StoreBillingProviderInterface::class)->verifyPlatformPayment('chk_opening', 'opening-id',
            Money::fromMinorUnits(100000, 'NGN')));
    }
}

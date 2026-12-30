<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Interfaces\StoreSubscriptionProviderInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsStoreSubscriptionProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_test']);
        Http::preventStrayRequests();
    }

    public function test_only_a_matching_monthly_product_without_a_trial_is_accepted(): void
    {
        $product = ['id' => 'prod_monthly', 'status' => 'active',
            'price' => ['price_type' => 'fixed', 'currency' => 'USD', 'amount' => '10.00'],
            'billing_cycle' => ['interval' => 'month', 'frequency' => 1], 'trial_period' => null];
        Http::fake(['sandbox-api.bachs.io/v1/products/prod_monthly' => Http::sequence()
            ->push($product)->push([...$product, 'trial_period' => ['interval' => 'day', 'frequency' => 7]])]);
        $provider = app(StoreSubscriptionProviderInterface::class);
        $this->assertTrue($provider->verifyProduct('prod_monthly', 1000));
        $this->assertFalse($provider->verifyProduct('prod_monthly', 1000));
    }

    public function test_checkout_uses_the_server_selected_product_and_store_metadata(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/checkout-sessions' => Http::response([
            'checkout_id' => 'chk_sub', 'checkout_url' => 'https://checkout.example/sub',
        ], 201)]);
        $result = app(StoreSubscriptionProviderInterface::class)->initialize('attempt', 'store', 'prod_monthly',
            'owner@example.com', 'https://example.com/success', 'https://example.com/cancel');
        $this->assertSame('chk_sub', $result->providerCheckoutReference);
        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('X-Account-Id')
            && $request->hasHeader('Idempotency-Key', 'kobbi-store-subscription-attempt')
            && $request['product_cart'] === [['product_id' => 'prod_monthly', 'quantity' => 1]]
            && $request['billing_currency'] === 'USD'
            && $request['metadata'] === ['kobbi_subscription_id' => 'attempt', 'kobbi_store_id' => 'store']);
    }
}

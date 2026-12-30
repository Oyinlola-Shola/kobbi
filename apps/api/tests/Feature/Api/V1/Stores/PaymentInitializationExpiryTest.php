<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PaymentInitializationExpiryTest extends TestCase
{
    use RefreshDatabase;
    use CheckoutFixtures;

    public function test_an_uncertain_initialization_cannot_be_resubmitted_after_the_provider_window(): void
    {
        [$buyer, , $store, $cart, $address, $option] = $this->fixture();
        $this->enableEligibility();
        DB::table('store_connected_accounts')->insert([
            'store_id' => $store->id, 'provider_account_reference' => 'acct_store',
            'provisioning_status' => 'provisioned', 'idempotency_key' => 'account-key',
            'contact_email' => $buyer->email, 'display_name' => 'Store', 'country' => 'NG',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($buyer);
        $orderId = $this->postJson('/api/v1/checkout', ['cartId' => $cart->id, 'addressId' => $address->id,
            'deliveryOptionId' => $option->id], ['Idempotency-Key' => 'checkout'])->assertCreated()->json('data.id');
        $payments = app(MarketplacePaymentRepositoryInterface::class);
        $payment = $payments->claim($buyer, $orderId, hash('sha256', 'payment'));
        $payments->markUncertain($payment);
        DB::table('marketplace_payments')->where('id', $payment->id)->update(['created_at' => now()->subHours(25)]);
        $provider = \Mockery::mock(PaymentProviderInterface::class);
        $provider->shouldNotReceive('initializePayment');
        $this->app->instance(PaymentProviderInterface::class, $provider);
        $this->postJson('/api/v1/payments', ['orderId' => $orderId], ['Idempotency-Key' => 'payment'])->assertConflict();
        $this->assertDatabaseHas('marketplace_payments', ['id' => $payment->id, 'status' => 'uncertain']);
    }
}

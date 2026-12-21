<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Services\Escrow\Commands\HoldOrderProceedsInEscrowCommand;
use App\Types\Money;
use App\Enums\ProcessingFeePayer;
use App\Services\Escrow\Commands\ReleaseEscrowFundsAfterBuyerConfirmsReceiptCommand;
use App\Services\Escrow\Commands\ReleaseEligibleEscrowsCommand;
use App\Errors\EscrowNotEligibleException;
use Illuminate\Support\Facades\Http;
use App\Enums\ProductStatus;
use App\Enums\StorePublicationStatus;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class EscrowFeeRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_fee_recovery_waits_for_paid_transfer(): void
    {
        RateLimiter::for('authenticated-api', fn () => Limit::none());
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        Sanctum::actingAs($seller);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        $product = $this->postJson('/api/v1/stores/'.$store.'/products', [
            'name' => 'Bag', 'description' => 'Canvas', 'price' => ['amountMinor' => 1000, 'currency' => 'NGN'],
        ])->assertCreated()->json('data.id');
        $variant = DB::table('product_variants')->where('product_id', $product)->value('id');
        DB::table('stores')->where('id', $store)->update(['publication_status' => StorePublicationStatus::Published->value]);
        DB::table('products')->where('id', $product)->update(['status' => ProductStatus::Published->value]);
        DB::table('inventory_items')->where('product_variant_id', $variant)->update(['quantity_on_hand' => 3]);
        $shipping = (string) Str::uuid();
        DB::table('shipping_options')->insert(['id' => $shipping, 'store_id' => $store, 'name' => 'Local',
            'price_minor' => 200, 'currency' => 'NGN', 'is_active' => true]);
        $address = UserAddress::query()->create(['user_id' => $buyer->id, 'recipient_name' => 'Buyer',
            'address_line_1' => '1 Main Street', 'city' => 'Lagos', 'country_code' => 'NG']);
        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/carts/'.$store.'/items', ['variantId' => $variant, 'quantity' => 2])->assertNoContent();
        $cart = DB::table('carts')->where('user_id', $buyer->id)->value('id');
        $body = ['cartId' => $cart, 'deliveryOptionId' => $shipping, 'deliveryAddressId' => $address->id];
        $headers = ['Idempotency-Key' => (string) Str::uuid()];
        $order = $this->postJson('/api/v1/checkout', $body, $headers)->assertCreated()
            ->assertJsonPath('data.total.amountMinor', 2200)->json('data.id');
        config(['payments.commission_basis_points' => 500, 'payments.success_url' => 'https://example.com/success',
            'payments.cancel_url' => 'https://example.com/cancel', 'payments.providers.bachs.secret_key' => 'test']);
        DB::table('store_connected_accounts')->insert(['store_id' => $store, 'provisioning_status' => 'provisioned',
            'provider_account_reference' => 'acct_test', 'idempotency_key' => 'account-'.$store,
            'contact_email' => $seller->email, 'display_name' => 'Seller', 'country' => 'NG']);
        $account = ['id' => 'acct_test', 'responsibilities' => ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']],
            'dashboard_features' => ['payout_schedule' => false, 'manual_payouts' => false],
            'capabilities' => ['ngn_card_payments' => ['status' => 'active'], 'ngn_bank_transfer_payments' => ['status' => 'active'],
                'payouts' => ['status' => 'active']]];
        Http::preventStrayRequests();
        Http::fake([
            '*/v1/accounts/acct_test' => Http::response($account),
            '*/v1/balance_settings*' => Http::response(['schedule_by_currency' => ['NGN' => ['interval' => 'manual']]]),
            '*/v1/checkout-sessions' => Http::response(['checkout_id' => 'chk_test', 'checkout_url' => 'https://checkout.example.com/test']),
        ]);
        $this->postJson('/api/v1/payments', ['orderId' => $order])->assertOk()
            ->assertJsonPath('data.redirectUrl', 'https://checkout.example.com/test');
        $this->postJson('/api/v1/payments', ['orderId' => $order])->assertOk();
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseHas('payment_transactions', ['order_id' => $order, 'commission_minor' => 110]);
        Http::assertSentCount(5);
        $payment = DB::table('payment_transactions')->where('order_id', $order)->first();
        $gross = Money::fromMinorUnits(2200, 'NGN');
        $verified = new VerifiedPaymentTransaction('charge-test', 'chk_test', $payment->provider_reference, 'succeeded', true,
            $gross, $gross, Money::fromMinorUnits(110, 'NGN'), Money::fromMinorUnits(90, 'NGN'), ProcessingFeePayer::KobbiPlatform, now()->toDateTimeImmutable());
        $command = app(HoldOrderProceedsInEscrowCommand::class);
        $first = $command->holdOrderProceedsInEscrow($store, $payment->id, $verified);
        $this->assertSame($first, $command->holdOrderProceedsInEscrow($store, $payment->id, $verified));
        $this->assertDatabaseCount('escrow_records', 1);
        $this->assertDatabaseCount('ledger_transactions', 1);
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'paid']);
        $payments = \Mockery::mock(\App\Interfaces\PaymentProviderInterface::class);
        $payments->shouldReceive('verifyPaymentTransaction')->twice()->with('acct_test', 'charge-test')->andReturn($verified);
        $transfers = \Mockery::mock(\App\Interfaces\FundsTransferProviderInterface::class);
        $transfers->shouldReceive('recoverFundsFromStoreToPlatform')->once()
            ->andReturn(new \App\Dtos\FundsTransfers\CompletedFundsTransfer('tr_test', 'pending'));
        $transfers->shouldReceive('getStoreToPlatformTransfer')->once()->andReturn(new \App\Dtos\FundsTransfers\CompletedFundsTransfer('tr_test', 'paid'));
        $this->app->instance(\App\Interfaces\PaymentProviderInterface::class, $payments);
        $this->app->instance(\App\Interfaces\FundsTransferProviderInterface::class, $transfers);
        $recovery = app(\App\Services\Escrow\Commands\RecoverEscrowProcessingFeesCommand::class);
        $this->assertSame(0, $recovery->recoverEscrowProcessingFees());
        $this->assertDatabaseHas('escrow_records', ['payment_id' => $payment->id, 'fee_recovery_reference' => 'tr_test', 'fee_recorded_at' => null]);
        $this->assertSame(1, $recovery->recoverEscrowProcessingFees());
        $this->assertSame(0, $recovery->recoverEscrowProcessingFees());
        $this->assertDatabaseHas('escrow_records', ['payment_id' => $payment->id, 'processing_fee_minor' => 90]);
        $this->assertDatabaseCount('ledger_transactions', 2);
    }
}

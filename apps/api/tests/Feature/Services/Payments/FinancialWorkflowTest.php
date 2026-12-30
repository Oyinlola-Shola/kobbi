<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Payments;

use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\VerifiedFundsTransfer;
use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Dtos\Payments\VerifiedRefund;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\PlatformRole;
use App\Enums\ProcessingFeePayer;
use App\Interfaces\FundsTransferProviderInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use App\Services\Payments\Commands\ReconcilePaymentFeeCommand;
use App\Services\Escrow\Commands\ReleaseEligibleOrderEscrowCommand;
use App\Services\RiskManagement\Commands\UpdateOrderRiskHoldCommand;
use App\Services\Refunds\Commands\AuthorizeBuyerRefundCommand;
use App\Services\Refunds\Commands\ProcessOrderRefundCommand;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FinancialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_paid_fee_is_recovered_only_after_verified_transfer(): void
    {
        [$store, $order, $payment, $escrow, $accounts, $reference] = $this->fixture(false);
        config(['payments.providers.bachs.platform_account_reference' => 'acct_platform']);
        $money = fn (int $amount) => Money::fromMinorUnits($amount, 'NGN');
        $provider = \Mockery::mock(PaymentProviderInterface::class);
        $provider->shouldReceive('verifyPaymentTransaction')->twice()->andReturn(new VerifiedPaymentTransaction(
            'ch_test', 'chk_test', $reference, 'succeeded', true, $money(1000), $money(1000), $money(100),
            $money(40), ProcessingFeePayer::KobbiPlatform, now()->toDateTimeImmutable()));
        $transfers = \Mockery::mock(FundsTransferProviderInterface::class);
        $transfers->shouldReceive('recoverFundsFromStoreToPlatform')->once()->andReturn(new CompletedFundsTransfer('tr_test', 'paid'));
        $transfers->shouldReceive('findTransferForAccount')->once()->andReturn(new VerifiedFundsTransfer('tr_test',
            'acct_store', 'acct_platform', 'KOBBI-FEE-'.$payment, 'paid', $money(40)));
        $this->app->instance(PaymentProviderInterface::class, $provider);
        $this->app->instance(FundsTransferProviderInterface::class, $transfers);
        $command = app(ReconcilePaymentFeeCommand::class);
        $command->reconcilePaymentFee($order, $payment);
        $this->assertDatabaseHas('order_escrows', ['id' => $escrow, 'locked_minor' => 900, 'fee_settled_at' => null]);
        $command->reconcilePaymentFee($order, $payment);
        $this->assertDatabaseHas('order_escrows', ['id' => $escrow, 'locked_minor' => 860]);
        $this->assertDatabaseHas('payment_fee_recoveries', ['payment_id' => $payment, 'status' => 'completed']);
        $this->assertDatabaseCount('payment_fee_recoveries', 1);
    }

    public function test_full_refund_funds_commission_before_submitting_and_reconciles_once(): void
    {
        [$store, $order, $payment, $escrow, $accounts, $reference] = $this->fixture(true);
        config(['payments.providers.bachs.platform_account_reference' => 'acct_platform']);
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        $dispute = (string) Str::uuid();
        DB::table('order_disputes')->insert(['id' => $dispute, 'order_id' => $order, 'buyer_user_id' => $store->owner_user_id,
            'reason' => 'Damaged product', 'previous_status' => 'paid', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $result = app(AuthorizeBuyerRefundCommand::class)->authorizeBuyerRefund($admin, $dispute, 'Evidence accepted');
        $id = $result['refundId'];
        $this->assertSame($id, app(AuthorizeBuyerRefundCommand::class)->authorizeBuyerRefund($admin, $dispute, 'Evidence accepted')['refundId']);
        $money = fn (int $amount) => Money::fromMinorUnits($amount, 'NGN');
        $transfers = \Mockery::mock(FundsTransferProviderInterface::class);
        $transfers->shouldReceive('sendFundsFromPlatformToStore')->once()->andReturn(new CompletedFundsTransfer('tr_test', 'paid'));
        $transfers->shouldReceive('findTransferForAccount')->once()->andReturn(new VerifiedFundsTransfer('tr_test',
            'acct_platform', 'acct_store', 'KOBBI-RF-FUND-'.$id, 'paid', $money(100)));
        $provider = \Mockery::mock(PaymentProviderInterface::class);
        $provider->shouldReceive('refundPayment')->once()->andReturn(new PaymentRefundResult('refund_test', 'processing'));
        $provider->shouldReceive('findRefund')->once()->andReturn(new VerifiedRefund('refund_test', 'ch_test',
            'KOBBI-RF-'.$id, 'success', $money(1000), $money(1000), $money(0), 'org'));
        $this->app->instance(PaymentProviderInterface::class, $provider);
        $this->app->instance(FundsTransferProviderInterface::class, $transfers);
        $worker = app(ProcessOrderRefundCommand::class);
        for ($i = 0; $i < 5; $i++) {
            $worker->processOrderRefund($id);
        }
        $this->assertDatabaseHas('order_refunds', ['id' => $id, 'status' => 'completed']);
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'refunded']);
        $this->assertDatabaseHas('order_escrows', ['id' => $escrow, 'status' => 'refunded']);
        $this->assertDatabaseHas('order_disputes', ['id' => $dispute, 'status' => 'buyer_resolved']);
    }

    public function test_risk_hold_blocks_release_until_an_authorized_release(): void
    {
        [$store, $order] = $this->fixture(false);
        DB::table('orders')->where('id', $order)->update(['status' => 'receipt_confirmed']);
        DB::table('order_escrows')->where('order_id', $order)->update(['fee_settled_at' => now()]);
        DB::table('order_deliveries')->insert(['id' => (string) Str::uuid(), 'order_id' => $order,
            'store_id' => $store->id, 'dispatched_at' => now(), 'delivered_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $admin = User::factory()->create();
        $admin->forceFill(['platform_role' => PlatformRole::Superadmin])->save();
        $holds = app(UpdateOrderRiskHoldCommand::class);
        $holds->updateOrderRiskHold($admin, $order, false, 'Investigating payment', 'password', null);
        $release = app(ReleaseEligibleOrderEscrowCommand::class);
        $this->assertFalse($release->releaseEligibleOrderEscrow($order));
        $holds->updateOrderRiskHold($admin, $order, true, 'Investigation complete', 'password', null);
        $this->assertTrue($release->releaseEligibleOrderEscrow($order));
        $this->assertFalse($release->releaseEligibleOrderEscrow($order));
    }

    public function test_provider_dispute_blocks_escrow_even_after_webhook_processing(): void
    {
        [$store, $order] = $this->fixture(false);
        DB::table('orders')->where('id', $order)->update(['status' => 'receipt_confirmed']);
        DB::table('order_escrows')->where('order_id', $order)->update(['fee_settled_at' => now()]);
        DB::table('order_deliveries')->insert(['id' => (string) Str::uuid(), 'order_id' => $order,
            'store_id' => $store->id, 'dispatched_at' => now(), 'delivered_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        app(\App\Interfaces\MarketplacePaymentRepositoryInterface::class)->receive(
            new \App\Dtos\Payments\ProviderWebhookEvent('evt_dispute', 'dispute.created', now()->toDateTimeImmutable(),
                'acct_store', ['charge_id' => 'ch_test']),
        );
        DB::table('payment_webhook_events')->where('provider_event_id', 'evt_dispute')->update(['status' => 'ignored']);
        $this->assertFalse(app(ReleaseEligibleOrderEscrowCommand::class)->releaseEligibleOrderEscrow($order));
        $this->assertDatabaseHas('order_escrows', ['order_id' => $order, 'status' => 'held']);
    }

    public function test_only_a_verified_won_dispute_removes_the_provider_hold(): void
    {
        [, , $payment] = $this->fixture(false);
        $payments = app(\App\Interfaces\MarketplacePaymentRepositoryInterface::class);
        $settlement = app(\App\Interfaces\PaymentSettlementRepositoryInterface::class);
        $payments->receive(new \App\Dtos\Payments\ProviderWebhookEvent('evt_created', 'dispute.created',
            now()->toDateTimeImmutable(), 'acct_store', ['dispute_id' => 'dsp_test', 'charge_id' => 'ch_test']));
        $event = DB::table('payment_webhook_events')->where('provider_event_id', 'evt_created')->firstOrFail();
        $this->assertTrue($settlement->hasProviderDispute($payment));
        $payments->recordVerifiedDispute($event->id, new \App\Dtos\Payments\VerifiedProviderDispute(
            'dsp_test', 'ch_test', 'under_review', now()->toDateTimeImmutable()));
        $this->assertTrue($settlement->hasProviderDispute($payment));
        $payments->receive(new \App\Dtos\Payments\ProviderWebhookEvent('evt_won', 'dispute.won',
            now()->toDateTimeImmutable(), 'acct_store', ['dispute_id' => 'dsp_test', 'charge_id' => 'ch_test']));
        $event = DB::table('payment_webhook_events')->where('provider_event_id', 'evt_won')->firstOrFail();
        $payments->recordVerifiedDispute($event->id, new \App\Dtos\Payments\VerifiedProviderDispute(
            'dsp_test', 'ch_test', 'won', now()->addSecond()->toDateTimeImmutable()));
        $this->assertFalse($settlement->hasProviderDispute($payment));
    }

    private function fixture(bool $disputed): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $buyer = User::factory()->create();
        $id = fn () => (string) Str::uuid();
        $option = $id();
        DB::table('shipping_options')->insert(['id' => $option, 'store_id' => $store->id, 'name' => 'Delivery',
            'country_code' => 'NG', 'price_minor' => 0, 'currency' => 'NGN', 'created_at' => now(), 'updated_at' => now()]);
        $order = $id();
        DB::table('orders')->insert(['id' => $order, 'store_id' => $store->id, 'buyer_user_id' => $buyer->id,
            'cart_id' => $id(), 'shipping_option_id' => $option, 'idempotency_key' => hash('sha256', $order),
            'fingerprint' => hash('sha256', $order), 'status' => $disputed ? 'disputed' : 'paid', 'currency' => 'NGN',
            'subtotal_minor' => 1000, 'shipping_minor' => 0, 'commission_minor' => 100, 'commission_basis_points' => 1000,
            'total_minor' => 1000, 'address_snapshot' => '{}', 'shipping_name' => 'Delivery', 'expires_at' => now()->addHour(),
            'created_at' => now(), 'updated_at' => now()]);
        $wallets = app(WalletLedgerRepositoryInterface::class);
        $accounts = $wallets->provisionWallet($store->id, 'NGN')->accounts->keyBy(fn ($a) => $a->type->value);
        $commission = $wallets->platformAccount(LedgerAccountType::PlatformCommission, 'NGN')->id;
        $transaction = app(PostLedgerTransactionCommand::class)->postLedgerTransaction('seed', 'seed', [
            new LedgerPostingLine($accounts[LedgerAccountType::ProviderClearing->value]->id, LedgerEntrySide::Debit, Money::fromMinorUnits(1000, 'NGN')),
            new LedgerPostingLine($accounts[$disputed ? LedgerAccountType::DisputeHold->value : LedgerAccountType::StoreLocked->value]->id,
                LedgerEntrySide::Credit, Money::fromMinorUnits(900, 'NGN')),
            new LedgerPostingLine($commission, LedgerEntrySide::Credit, Money::fromMinorUnits(100, 'NGN')),
        ]);
        $payment = $id();
        $reference = 'payment-test';
        DB::table('marketplace_payments')->insert(['id' => $payment, 'order_id' => $order, 'buyer_user_id' => $buyer->id,
            'idempotency_key' => hash('sha256', $payment), 'reference' => $reference, 'account_reference' => 'acct_store',
            'checkout_reference' => 'chk_test', 'charge_reference' => 'ch_test', 'status' => 'verified',
            'created_at' => now(), 'updated_at' => now()]);
        $escrow = $id();
        DB::table('order_escrows')->insert(['id' => $escrow, 'order_id' => $order, 'payment_id' => $payment,
            'ledger_transaction_id' => $transaction->id, 'locked_minor' => 900, 'currency' => 'NGN',
            'status' => 'held', 'fee_settled_at' => $disputed ? now() : null, 'created_at' => now(), 'updated_at' => now()]);

        return [$store, $order, $payment, $escrow, $accounts, $reference];
    }
}

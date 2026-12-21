<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Dtos\Payments\LedgerLine;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\RiskHoldRepositoryInterface;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class WithdrawalExecutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_execution_reconciles_payout_and_releases_unused_fee_reserve(): void
    {
        RateLimiter::for('authenticated-api', fn () => Limit::none());
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Seller'])->assertCreated()->json('data.id');
        DB::table('store_connected_accounts')->insert(['store_id' => $store, 'provisioning_status' => 'provisioned',
            'provider_account_reference' => 'acct_test', 'idempotency_key' => 'account-'.$store,
            'contact_email' => $owner->email, 'display_name' => 'Seller', 'country' => 'NG']);
        config(['payments.withdrawal_maximum_minor' => 1000, 'payments.withdrawal_daily_maximum_minor' => 1500, 'payments.withdrawal_execution_enabled' => true, 'payments.withdrawal_fee_reserve_minor' => 100]);
        $provider = $this->mock(PayoutProviderInterface::class);
        $provider->shouldReceive('getConnectedAccountPayoutDestination')->with('acct_test', 'pd_test')
            ->andReturn(['id' => 'pd_test', 'status' => 'approved', 'is_usable' => true, 'currency' => 'NGN']);
        $money = Money::fromMinorUnits(2000, 'NGN');
        app(PostLedgerTransactionCommand::class)->postLedgerTransaction($store, 'hold-test', 'hold-test',
            LedgerTransactionType::BuyerPaymentVerified, [
                new LedgerLine(LedgerAccountType::ProviderClearing, LedgerEntryDirection::Debit, $money),
                new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Credit, $money),
            ]);
        app(PostLedgerTransactionCommand::class)->postLedgerTransaction($store, 'release-test', 'release-test',
            LedgerTransactionType::EscrowReleased, [
                new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Debit, $money),
                new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Credit, $money),
            ]);
        $url = '/api/v1/stores/'.$store.'/withdrawals';
        $key = ['Idempotency-Key' => (string) Str::uuid()];
        $body = ['destination' => 'pd_test', 'amountMinor' => 800];
        $id = $this->postJson($url, $body, $key)->assertCreated()->assertJsonPath('data.status', 'requested')->json('data.id');
        $this->postJson($url, $body, $key)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson($url, array_merge($body, ['amountMinor' => 900]), $key)->assertConflict();
        $this->postJson($url, $body, ['Idempotency-Key' => (string) Str::uuid()])->assertConflict();
        $this->getJson('/api/v1/stores/'.$store.'/wallet')->assertOk()->assertJsonPath('data.0.withdrawable', 1200)
            ->assertJsonPath('data.0.withdrawalPending', 800);
        $this->assertDatabaseCount('withdrawal_requests', 1);
        $accounts = $this->mock(\App\Interfaces\ConnectedAccountProviderInterface::class);
        $accounts->shouldReceive('getStoreAccountStatus')->once()->andReturn([
            'id' => 'acct_test', 'responsibilities' => ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']],
            'dashboard_features' => ['payout_schedule' => false, 'manual_payouts' => false],
            'capabilities' => ['payouts' => ['status' => 'active']],
        ]);
        $accounts->shouldReceive('getStorePayoutSchedule')->once()->andReturn(['schedule_by_currency' => ['NGN' => ['interval' => 'manual']]]);
        $fee = Money::fromMinorUnits(60, 'NGN');
        $provider->shouldReceive('findConnectedAccountPayout')->twice()->andReturn(null,
            new \App\Dtos\Payouts\CreatedPayout('pay_test', 'completed', $fee));
        $provider->shouldReceive('createConnectedAccountPayout')->once()
            ->andReturn(new \App\Dtos\Payouts\CreatedPayout('pay_test', 'pending', $fee));
        $command = app(\App\Services\Withdrawals\Commands\ProcessWithdrawalsCommand::class);
        $this->assertSame(1, $command->processWithdrawals());
        $this->assertDatabaseHas('withdrawal_requests', ['id' => $id, 'status' => 'processing', 'reserved_fee_minor' => 100]);
        $this->assertSame(1, $command->processWithdrawals());
        $this->assertSame(0, $command->processWithdrawals());
        $this->assertDatabaseHas('withdrawal_requests', ['id' => $id, 'status' => 'completed', 'actual_fee_minor' => 60]);
        $this->getJson('/api/v1/stores/'.$store.'/wallet')->assertOk()->assertJsonPath('data.0.withdrawable', 1140)
            ->assertJsonPath('data.0.withdrawalPending', 0);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use App\Dtos\Payouts\PayoutDestination;
use App\Dtos\Payouts\VerifiedPayout;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\PayoutProviderInterface;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\Store;
use App\Models\StoreWithdrawal;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Services\Withdrawals\Commands\ProcessStoreWithdrawalCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_uncertain_payout_is_reconciled_once_without_spending_locked_funds(): void
    {
        [$owner, $store] = $this->store();
        $wallets = app(WalletLedgerRepositoryInterface::class);
        $accounts = $wallets->provisionWallet($store->id, 'NGN')->accounts->keyBy(fn ($account) => $account->type->value);
        $post = app(PostLedgerTransactionCommand::class);
        $clearing = $accounts[LedgerAccountType::ProviderClearing->value]->id;
        foreach ([LedgerAccountType::StoreWithdrawable->value => 5000, LedgerAccountType::StoreLocked->value => 3000] as $type => $amount) {
            $money = Money::fromMinorUnits($amount, 'NGN');
            $post->postLedgerTransaction('seed:'.$type, 'seed:'.$type, [
                new LedgerPostingLine($clearing, LedgerEntrySide::Debit, $money),
                new LedgerPostingLine($accounts[$type]->id, LedgerEntrySide::Credit, $money),
            ]);
        }
        config(['kobbi.withdrawals.enabled' => true, 'kobbi.withdrawals.maximum_request_minor' => 5000,
            'kobbi.withdrawals.daily_limit_minor' => 8000]);
        $provider = \Mockery::mock(PayoutProviderInterface::class);
        $provider->shouldReceive('destination')->with('acct_store', 'pd_test')->andReturn(new PayoutDestination('pd_test', 'NGN', true));
        $provider->shouldReceive('createConnectedAccountPayout')->once()->andThrow(new \RuntimeException());
        $this->app->instance(PayoutProviderInterface::class, $provider);
        $connected = \Mockery::mock(ConnectedAccountProviderInterface::class);
        $connected->shouldReceive('getStoreAccountStatus')->andReturn(['id' => 'acct_store',
            'responsibilities' => ['losses' => ['collector' => 'platform'], 'fees' => ['collector' => 'platform']],
            'dashboard_features' => ['payout_schedule' => false, 'manual_payouts' => false, 'change_payout_destination' => false, 'refunds' => false],
            'capabilities' => ['payouts' => ['status' => 'active']]]);
        $connected->shouldReceive('getStorePayoutSchedule')->andReturn(['schedule_by_currency' => ['NGN' => ['interval' => 'manual']]]);
        $this->app->instance(ConnectedAccountProviderInterface::class, $connected);
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($owner);
        $path = "/api/v1/stores/$store->id/withdrawals";
        $payload = ['amountMinor' => 1000, 'currency' => 'NGN', 'destinationId' => 'pd_test', 'password' => 'password'];
        $response = $this->postJson($path, $payload, ['Idempotency-Key' => 'first'])->assertCreated();
        $id = $response->json('data.id');
        $this->postJson($path, $payload, ['Idempotency-Key' => 'first'])->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson($path, [...$payload, 'amountMinor' => 1001], ['Idempotency-Key' => 'first'])->assertConflict();
        $this->postJson($path, [...$payload, 'amountMinor' => 5000], ['Idempotency-Key' => 'second'])->assertConflict();
        $this->assertSame(4000, $wallets->balances($owner, $store->id, 'NGN')['withdrawable']);
        $this->assertSame(3000, $wallets->balances($owner, $store->id, 'NGN')['locked']);
        $worker = app(ProcessStoreWithdrawalCommand::class);
        $worker->processStoreWithdrawal($id);
        $withdrawal = StoreWithdrawal::query()->findOrFail($id);
        $this->assertSame('uncertain', $withdrawal->status->value);
        $provider->shouldReceive('findPayout')->once()->andReturn(new VerifiedPayout('pay_test', $withdrawal->reference, 'pd_test',
            'completed', Money::fromMinorUnits(1000, 'NGN'), Money::fromMinorUnits(40, 'NGN'), Money::fromMinorUnits(1040, 'NGN')));
        $worker->processStoreWithdrawal($id);
        $worker->processStoreWithdrawal($id);
        $this->assertSame('completed', $withdrawal->refresh()->status->value);
        $this->assertSame(4000, $wallets->balances($owner, $store->id, 'NGN')['withdrawable']);
        $this->assertSame(3000, $wallets->balances($owner, $store->id, 'NGN')['locked']);
        $expense = DB::table('ledger_accounts')->whereNull('wallet_id')->where('type', 'platform_processing_fees')->first();
        $this->assertNotNull($expense);
        $this->assertDatabaseHas('ledger_entries', ['account_id' => $expense->id, 'amount_minor' => 40, 'side' => 'debit']);
    }

    public function test_withdrawals_require_store_permission_and_enabled_configuration(): void
    {
        [$owner, $store] = $this->store();
        $this->withoutMiddleware(ThrottleRequests::class);
        $path = "/api/v1/stores/$store->id/withdrawals";
        $payload = ['amountMinor' => 1, 'currency' => 'NGN', 'destinationId' => 'pd_test', 'password' => 'password'];
        $this->postJson($path, $payload)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson($path, $payload, ['Idempotency-Key' => 'first'])->assertNotFound();
        Sanctum::actingAs($owner);
        config(['kobbi.withdrawals.enabled' => false]);
        $this->postJson($path, $payload, ['Idempotency-Key' => 'first'])->assertConflict();
        $this->postJson($path, [...$payload, 'amountMinor' => 0], ['Idempotency-Key' => 'first'])->assertUnprocessable();
        $this->assertDatabaseCount('store_withdrawals', 0);
    }

    private function store(): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => 'Store', 'slug' => 'store']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => StoreMemberRole::Owner, 'status' => StoreMemberStatus::Active]);
        DB::table('store_connected_accounts')->insert(['store_id' => $store->id, 'provider_account_reference' => 'acct_store',
            'provisioning_status' => 'provisioned', 'idempotency_key' => 'account-key', 'contact_email' => $owner->email,
            'display_name' => 'Store', 'country' => 'NG', 'created_at' => now(), 'updated_at' => now()]);

        return [$owner, $store];
    }
}

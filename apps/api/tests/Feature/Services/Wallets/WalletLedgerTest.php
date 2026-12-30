<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Wallets;

use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntrySide;
use App\Errors\RequestConflictException;
use App\Interfaces\WalletLedgerRepositoryInterface;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\Store;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Services\Wallets\Commands\ProvisionStoreWalletCommand;
use App\Types\LedgerPostingLine;
use App\Types\Money;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class WalletLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_balanced_postings_are_idempotent_immutable_and_cannot_spend_locked_funds(): void
    {
        [$owner, $store] = $this->store();
        $ledger = app(WalletLedgerRepositoryInterface::class);
        $wallet = app(ProvisionStoreWalletCommand::class)->provisionStoreWallet($store->id, 'NGN');
        $accounts = $wallet->accounts->keyBy(fn ($account) => $account->type->value);
        $clearing = $accounts[LedgerAccountType::ProviderClearing->value]->id;
        $locked = $accounts[LedgerAccountType::StoreLocked->value]->id;
        $withdrawable = $accounts[LedgerAccountType::StoreWithdrawable->value]->id;
        $amount = Money::fromMinorUnits(1000, 'NGN');
        $lines = [new LedgerPostingLine($clearing, LedgerEntrySide::Debit, $amount),
            new LedgerPostingLine($locked, LedgerEntrySide::Credit, $amount)];
        $post = app(PostLedgerTransactionCommand::class);
        $transaction = $post->postLedgerTransaction('payment:test', 'payment-key', $lines);
        $this->assertSame($transaction->id, $post->postLedgerTransaction('payment:test', 'payment-key', $lines)->id);
        $this->assertSame(2, LedgerEntry::query()->where('transaction_id', $transaction->id)->count());
        $this->assertSame(1000, $ledger->balances($owner, $store->id, 'NGN')['locked']);
        $this->assertSame(0, $ledger->balances($owner, $store->id, 'NGN')['withdrawable']);

        try {
            $post->postLedgerTransaction('payment:other', 'payment-key', $lines);
            $this->fail('A changed idempotency payload was accepted.');
        } catch (RequestConflictException) {
            $this->assertTrue(true);
        }
        try {
            $post->postLedgerTransaction('withdrawal:test', 'withdrawal-key', [
                new LedgerPostingLine($withdrawable, LedgerEntrySide::Debit, $amount),
                new LedgerPostingLine($clearing, LedgerEntrySide::Credit, $amount),
            ]);
            $this->fail('A negative withdrawable balance was accepted.');
        } catch (RequestConflictException) {
            $this->assertDatabaseMissing('ledger_transactions', ['reference' => 'withdrawal:test']);
        }
        try {
            DB::transaction(fn () => DB::table('ledger_entries')->where('transaction_id', $transaction->id)->delete());
            $this->fail('A posted entry was deleted.');
        } catch (QueryException) {
            $this->assertSame(2, LedgerEntry::query()->where('transaction_id', $transaction->id)->count());
        }
    }

    public function test_reversals_are_linked_and_database_rejects_unbalanced_transactions(): void
    {
        [, $store] = $this->store();
        $wallet = app(ProvisionStoreWalletCommand::class)->provisionStoreWallet($store->id, 'NGN');
        $accounts = $wallet->accounts->keyBy(fn ($account) => $account->type->value);
        $clearing = $accounts[LedgerAccountType::ProviderClearing->value]->id;
        $locked = $accounts[LedgerAccountType::StoreLocked->value]->id;
        $amount = Money::fromMinorUnits(250, 'NGN');
        $post = app(PostLedgerTransactionCommand::class);
        $original = $post->postLedgerTransaction('original', 'original-key', [
            new LedgerPostingLine($clearing, LedgerEntrySide::Debit, $amount),
            new LedgerPostingLine($locked, LedgerEntrySide::Credit, $amount),
        ]);
        $reversal = [
            new LedgerPostingLine($locked, LedgerEntrySide::Debit, $amount),
            new LedgerPostingLine($clearing, LedgerEntrySide::Credit, $amount),
        ];
        $reversed = $post->postLedgerTransaction('reversal', 'reversal-key', $reversal, $original->id);
        $this->assertSame($original->id, $reversed->reverses_transaction_id);
        try {
            $post->postLedgerTransaction('second-reversal', 'second-key', $reversal, $original->id);
            $this->fail('A duplicate reversal was accepted.');
        } catch (RequestConflictException) {
            $this->assertDatabaseMissing('ledger_transactions', ['reference' => 'second-reversal']);
        }
        try {
            DB::transaction(function () use ($clearing): void {
                $transaction = LedgerTransaction::query()->create(['reference' => 'invalid', 'idempotency_key' => hash('sha256', 'invalid'),
                    'fingerprint' => hash('sha256', 'invalid'), 'currency' => 'NGN']);
                LedgerEntry::query()->create(['transaction_id' => $transaction->id, 'account_id' => $clearing,
                    'currency' => 'NGN', 'side' => 'debit', 'amount_minor' => 1]);
                $transaction->fill(['posted_at' => now()])->save();
                DB::statement('SET CONSTRAINTS ledger_transaction_balanced IMMEDIATE');
            });
            $this->fail('An unbalanced transaction was accepted by PostgreSQL.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('ledger_transactions', ['reference' => 'invalid']);
        }
    }

    public function test_wallet_reads_require_current_store_permission(): void
    {
        [$owner, $store] = $this->store();
        [$other, $otherStore] = $this->store('other');
        $this->withoutMiddleware(ThrottleRequests::class);
        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/stores/$store->id/wallet")
            ->assertOk()->assertJsonPath('data.withdrawable', 0);
        $this->getJson("/api/v1/stores/$otherStore->id/wallet")->assertNotFound();
        $this->getJson("/api/v1/stores/$store->id/wallet?currency=BAD")->assertUnprocessable();
        $this->getJson("/api/v1/stores/$store->id/wallet/transactions")->assertOk();
    }

    private function store(string $slug = 'store'): array
    {
        $owner = User::factory()->create();
        $store = Store::query()->create(['owner_user_id' => $owner->id, 'name' => $slug,
            'slug' => $slug, 'publication_status' => 'draft']);
        $store->memberships()->create(['user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);

        return [$owner, $store];
    }
}

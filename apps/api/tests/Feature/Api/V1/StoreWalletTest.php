<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Dtos\Payments\LedgerLine;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionType;
use App\Errors\LedgerPostingException;
use App\Models\User;
use App\Services\Wallets\Commands\PostLedgerTransactionCommand;
use App\Types\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StoreWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_postings_are_balanced_idempotent_and_scoped_to_the_store(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Wallet seller'])->assertCreated()->json('data.id');
        $command = app(PostLedgerTransactionCommand::class);
        $amount = Money::fromMinorUnits(1000, 'NGN');
        $lines = [
            new LedgerLine(LedgerAccountType::ProviderClearing, LedgerEntryDirection::Debit, $amount),
            new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Credit, $amount),
        ];
        $id = $command->postLedgerTransaction($store, 'payment-1', 'key-1', LedgerTransactionType::BuyerPaymentVerified, $lines);
        $this->assertSame($id, $command->postLedgerTransaction($store, 'payment-1', 'key-1', LedgerTransactionType::BuyerPaymentVerified, $lines));
        $this->assertDatabaseCount('ledger_entries', 2);
        $this->getJson('/api/v1/stores/'.$store.'/wallet')->assertOk()->assertJsonPath('data.0.locked', 1000)
            ->assertJsonPath('data.0.withdrawable', 0);
        $this->getJson('/api/v1/stores/'.$store.'/wallet/history')->assertOk()->assertJsonPath('data.0.id', $id);
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/stores/'.$store.'/wallet')->assertForbidden();
    }

    public function test_unbalanced_and_overdrawn_postings_are_rejected(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $store = $this->postJson('/api/v1/stores', ['name' => 'Empty wallet'])->assertCreated()->json('data.id');
        $command = app(PostLedgerTransactionCommand::class);
        $amount = Money::fromMinorUnits(100, 'NGN');
        try {
            $command->postLedgerTransaction($store, 'release', 'release', LedgerTransactionType::EscrowReleased, [
                new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Debit, $amount),
                new LedgerLine(LedgerAccountType::StoreWithdrawable, LedgerEntryDirection::Credit, $amount),
            ]);
            $this->fail('An empty locked balance cannot be released.');
        } catch (LedgerPostingException) {
            $this->assertDatabaseCount('ledger_transactions', 0);
        }
        $this->expectException(LedgerPostingException::class);
        $command->postLedgerTransaction($store, 'invalid', 'invalid', LedgerTransactionType::BuyerPaymentVerified, [
            new LedgerLine(LedgerAccountType::ProviderClearing, LedgerEntryDirection::Debit, $amount),
            new LedgerLine(LedgerAccountType::StoreLocked, LedgerEntryDirection::Credit, Money::fromMinorUnits(99, 'NGN')),
        ]);
    }
}

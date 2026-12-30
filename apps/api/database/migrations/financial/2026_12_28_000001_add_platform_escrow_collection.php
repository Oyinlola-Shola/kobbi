<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_payments', function (Blueprint $table): void {
            $table->string('collection_model', 32)->default('direct_charge');
        });
        DB::statement('ALTER TABLE ledger_accounts DROP CONSTRAINT ledger_account_type_valid');
        DB::statement("ALTER TABLE ledger_accounts ADD CONSTRAINT ledger_account_type_valid CHECK (
            (wallet_id IS NOT NULL AND type IN ('provider_clearing', 'store_locked', 'store_withdrawable', 'store_withdrawal_pending', 'store_processing_fees', 'dispute_hold', 'advertising_prepaid'))
            OR (wallet_id IS NULL AND type IN ('platform_commission', 'platform_fee_advances', 'platform_processing_fees', 'buyer_refund_payable', 'platform_advertising_revenue', 'manual_adjustment'))
        )");
        Schema::table('store_withdrawals', function (Blueprint $table): void {
            $table->string('fee_collector', 16)->default('store');
        });
        Schema::create('escrow_transfers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('escrow_id')->unique()->constrained('order_escrows')->restrictOnDelete();
            $table->string('reference', 120)->unique();
            $table->string('status', 24);
            $table->string('provider_reference', 120)->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        if (DB::table('marketplace_payments')->where('collection_model', 'platform_escrow')->exists()) {
            throw new RuntimeException('Platform escrow payments prevent rollback.');
        }
        if (DB::table('ledger_accounts')->where('type', 'platform_processing_fees')->exists()) {
            throw new RuntimeException('Platform processing fees prevent rollback.');
        }
        DB::statement('ALTER TABLE ledger_accounts DROP CONSTRAINT ledger_account_type_valid');
        DB::statement("ALTER TABLE ledger_accounts ADD CONSTRAINT ledger_account_type_valid CHECK (
            (wallet_id IS NOT NULL AND type IN ('provider_clearing', 'store_locked', 'store_withdrawable', 'store_withdrawal_pending', 'store_processing_fees', 'dispute_hold', 'advertising_prepaid'))
            OR (wallet_id IS NULL AND type IN ('platform_commission', 'platform_fee_advances', 'buyer_refund_payable', 'platform_advertising_revenue', 'manual_adjustment'))
        )");
        if (DB::table('store_withdrawals')->where('fee_collector', 'platform')->exists()) {
            throw new RuntimeException('Platform payout fees prevent rollback.');
        }
        Schema::table('store_withdrawals', function (Blueprint $table): void {
            $table->dropColumn('fee_collector');
        });
        Schema::dropIfExists('escrow_transfers');
        Schema::table('marketplace_payments', function (Blueprint $table): void {
            $table->dropColumn('collection_model');
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceConstraint(true);
    }

    public function down(): void
    {
        if (DB::table('ledger_accounts')->whereIn('type', ['platform_billing_clearing', 'platform_store_billing_revenue'])->exists()) {
            throw new RuntimeException('Store billing accounts prevent rollback.');
        }
        $this->replaceConstraint(false);
    }

    private function replaceConstraint(bool $billing): void
    {
        DB::statement('ALTER TABLE ledger_accounts DROP CONSTRAINT ledger_account_type_valid');
        $extra = $billing ? ", 'platform_billing_clearing', 'platform_store_billing_revenue'" : '';
        DB::statement("ALTER TABLE ledger_accounts ADD CONSTRAINT ledger_account_type_valid CHECK (
            (wallet_id IS NOT NULL AND type IN ('provider_clearing', 'store_locked', 'store_withdrawable', 'store_withdrawal_pending', 'store_processing_fees', 'dispute_hold', 'advertising_prepaid'))
            OR (wallet_id IS NULL AND type IN ('platform_commission', 'platform_fee_advances', 'platform_processing_fees', 'buyer_refund_payable', 'platform_advertising_revenue', 'manual_adjustment'{$extra}))
        )");
    }
};

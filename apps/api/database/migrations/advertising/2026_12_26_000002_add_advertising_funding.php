<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('advertising_campaigns', function (Blueprint $table): void {
            $table->bigInteger('funded_minor')->default(0);
            $table->bigInteger('spent_minor')->default(0);
        });
        DB::statement('ALTER TABLE advertising_campaigns ADD CONSTRAINT advertising_budget_balance CHECK (spent_minor >= 0 AND funded_minor >= spent_minor AND funded_minor <= budget_minor)');
        Schema::create('advertising_funding', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('campaign_id');
            $table->foreign('campaign_id')->references('id')->on('advertising_campaigns');
            $table->string('idempotency_key', 64)->unique();
            $table->bigInteger('amount_minor');
            $table->uuid('ledger_transaction_id');
            $table->foreign('ledger_transaction_id')->references('id')->on('ledger_transactions');
            $table->timestampTz('created_at');
        });
        Schema::create('advertising_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('campaign_id');
            $table->foreign('campaign_id')->references('id')->on('advertising_campaigns');
            $table->uuid('serving_id');
            $table->string('type', 20);
            $table->bigInteger('amount_minor');
            $table->uuid('ledger_transaction_id');
            $table->foreign('ledger_transaction_id')->references('id')->on('ledger_transactions');
            $table->timestampTz('created_at');
            $table->unique(['serving_id', 'type']);
        });
        DB::statement('ALTER TABLE advertising_funding ADD CHECK (amount_minor > 0)');
        DB::statement('ALTER TABLE advertising_events ADD CHECK (amount_minor > 0 AND type IN (\'impression\', \'click\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('advertising_events');
        Schema::dropIfExists('advertising_funding');
        DB::statement('ALTER TABLE advertising_campaigns DROP CONSTRAINT advertising_budget_balance');
        Schema::table('advertising_campaigns', function (Blueprint $table): void {
            $table->dropColumn(['funded_minor', 'spent_minor']);
        });
    }
};

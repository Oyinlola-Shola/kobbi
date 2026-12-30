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
        Schema::create('order_deliveries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->uuid('store_id');
            $table->string('tracking_reference', 120)->nullable();
            $table->timestampTz('dispatched_at');
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampsTz();
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
        });
        Schema::create('escrow_releases', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('escrow_id')->unique()->constrained('order_escrows')->restrictOnDelete();
            $table->foreignUuid('ledger_transaction_id')->nullable()->constrained('ledger_transactions')->restrictOnDelete();
            $table->timestampTz('created_at');
        });
        Schema::create('order_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('method', 24);
            $table->timestampTz('confirmed_at');
        });
        Schema::create('order_disputes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('buyer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 1000);
            $table->string('previous_status', 32);
            $table->string('status', 24);
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('resolution_reason', 500)->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement("CREATE UNIQUE INDEX one_open_order_dispute ON order_disputes (order_id) WHERE status = 'open'");
        Schema::create('order_dispute_evidence', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('dispute_id')->constrained('order_disputes')->restrictOnDelete();
            $table->foreignUuid('media_file_id')->unique()->constrained('media_files')->restrictOnDelete();
            $table->foreignUuid('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_dispute_evidence');
        Schema::dropIfExists('order_disputes');
        Schema::dropIfExists('order_receipts');
        Schema::dropIfExists('escrow_releases');
        Schema::dropIfExists('order_deliveries');
    }
};

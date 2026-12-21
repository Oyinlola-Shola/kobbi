<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_refunds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('dispute_id')->unique()->constrained('order_disputes')->restrictOnDelete();
            $table->foreignUuid('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignUuid('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('provider_account_reference');
            $table->string('provider_charge_reference');
            $table->string('provider_transfer_reference')->nullable()->unique();
            $table->timestamp('commission_returned_at')->nullable();
            $table->string('provider_refund_reference')->nullable()->unique();
            $table->bigInteger('gross_minor');
            $table->bigInteger('commission_minor');
            $table->bigInteger('processing_fee_minor');
            $table->char('currency', 3);
            $table->string('status', 32);
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_refunds');
    }
};

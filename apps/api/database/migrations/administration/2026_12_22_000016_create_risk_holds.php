<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_holds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->uuid('order_id')->nullable();
            $table->foreignUuid('placed_by')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->timestamp('created_at');
            $table->foreignUuid('cleared_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('clearance_reason')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->foreign(['order_id', 'store_id'])->references(['id', 'store_id'])->on('orders')->restrictOnDelete();
            $table->index(['store_id', 'cleared_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_holds');
    }
};

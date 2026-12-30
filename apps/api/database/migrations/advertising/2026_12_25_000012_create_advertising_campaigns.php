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
        Schema::create('advertising_campaigns', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('product_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->bigInteger('budget_minor');
            $table->string('currency', 3);
            $table->string('status', 20);
            $table->text('review_reason')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['store_id', 'created_at', 'id']);
            $table->index(['status', 'created_at', 'id']);
        });
        DB::statement('ALTER TABLE advertising_campaigns ADD CONSTRAINT advertising_budget_positive CHECK (budget_minor > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('advertising_campaigns');
    }
};

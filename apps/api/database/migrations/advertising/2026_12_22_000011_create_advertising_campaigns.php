<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertising_campaigns', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('store_id')->constrained('stores')->restrictOnDelete();
            $table->uuid('product_id')->nullable();
            $table->string('name', 120);
            $table->string('objective', 32);
            $table->string('status', 32);
            $table->bigInteger('budget_minor');
            $table->char('currency', 3);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamps();
            $table->foreign(['product_id', 'store_id'])->references(['id', 'store_id'])->on('products')->restrictOnDelete();
        });
        Schema::create('advertising_campaign_placements', function (Blueprint $table): void {
            $table->foreignUuid('campaign_id')->constrained('advertising_campaigns')->restrictOnDelete();
            $table->string('placement', 32);
            $table->primary(['campaign_id', 'placement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertising_campaign_placements');
        Schema::dropIfExists('advertising_campaigns');
    }
};

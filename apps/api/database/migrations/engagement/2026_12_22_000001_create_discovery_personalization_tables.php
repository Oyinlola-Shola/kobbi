<?php

declare(strict_types=1);

use App\Constants\CatalogueSearchLimits;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discovery_preferences', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->boolean('search_opt_in')->default(false);
            $table->timestamps();
        });
        Schema::create('discovery_store_follows', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'store_id']);
        });
        Schema::create('discovery_search_activities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('term', CatalogueSearchLimits::MAXIMUM_QUERY_LENGTH);
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discovery_search_activities');
        Schema::dropIfExists('discovery_store_follows');
        Schema::dropIfExists('discovery_preferences');
    }
};

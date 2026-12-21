<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertising_campaigns', function (Blueprint $table): void {
            $table->bigInteger('unit_cost_minor')->nullable();
            $table->bigInteger('spent_minor')->default(0);
            $table->timestamp('budget_returned_at')->nullable();
        });
        Schema::table('advertising_events', function (Blueprint $table): void {
            $table->uuid('serving_token_id')->nullable()->unique();
            $table->bigInteger('charged_minor')->default(0);
            $table->unique(['impression_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('advertising_events', function (Blueprint $table): void {
            $table->dropUnique(['impression_id', 'type']);
            $table->dropUnique(['serving_token_id']);
            $table->dropColumn(['serving_token_id', 'charged_minor']);
        });
        Schema::table('advertising_campaigns', function (Blueprint $table): void {
            $table->dropColumn(['unit_cost_minor', 'spent_minor', 'budget_returned_at']);
        });
    }
};

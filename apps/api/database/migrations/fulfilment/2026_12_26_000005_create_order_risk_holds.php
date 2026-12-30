<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_risk_holds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders');
            $table->foreignUuid('placed_by')->constrained('users');
            $table->string('reason', 500);
            $table->timestampTz('created_at');
            $table->foreignUuid('released_by')->nullable()->constrained('users');
            $table->string('release_reason', 500)->nullable();
            $table->timestampTz('released_at')->nullable();
        });
        DB::statement('CREATE UNIQUE INDEX one_active_order_risk_hold ON order_risk_holds (order_id) WHERE released_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_risk_holds');
    }
};

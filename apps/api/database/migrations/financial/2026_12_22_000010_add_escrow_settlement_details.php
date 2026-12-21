<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escrow_records', function (Blueprint $table): void {
            $table->bigInteger('processing_fee_minor')->nullable();
            $table->timestamp('fee_recorded_at')->nullable();
            $table->timestamp('released_at')->nullable();
        });
        Schema::table('deliveries', function (Blueprint $table): void {
            $table->timestamp('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table): void {
            $table->dropColumn('delivered_at');
        });
        Schema::table('escrow_records', function (Blueprint $table): void {
            $table->dropColumn(['processing_fee_minor', 'fee_recorded_at', 'released_at']);
        });
    }
};

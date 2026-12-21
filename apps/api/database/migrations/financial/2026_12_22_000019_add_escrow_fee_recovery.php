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
            $table->bigInteger('expected_recovery_fee_minor')->nullable();
            $table->string('fee_recovery_reference')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('escrow_records', function (Blueprint $table): void {
            $table->dropUnique(['fee_recovery_reference']);
            $table->dropColumn(['expected_recovery_fee_minor', 'fee_recovery_reference']);
        });
    }
};

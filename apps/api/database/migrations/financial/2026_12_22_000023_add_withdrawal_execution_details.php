<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table): void {
            $table->bigInteger('reserved_fee_minor')->nullable();
            $table->bigInteger('actual_fee_minor')->nullable();
            $table->string('provider_payout_reference')->nullable()->unique();
            $table->string('provider_account_reference')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table): void {
            $table->dropUnique(['provider_payout_reference']);
            $table->dropColumn(['reserved_fee_minor', 'actual_fee_minor', 'provider_payout_reference', 'provider_account_reference']);
        });
    }
};

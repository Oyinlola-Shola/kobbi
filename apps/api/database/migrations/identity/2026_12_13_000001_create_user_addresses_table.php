<?php

declare(strict_types=1);

use App\Constants\UserAccountLimits;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_name', UserAccountLimits::MAXIMUM_NAME_LENGTH);
            $table->string('phone_number', UserAccountLimits::MAXIMUM_PHONE_NUMBER_LENGTH)->nullable();
            $table->string('address_line_1', UserAccountLimits::MAXIMUM_ADDRESS_LINE_LENGTH);
            $table->string('address_line_2', UserAccountLimits::MAXIMUM_ADDRESS_LINE_LENGTH)->nullable();
            $table->string('city', UserAccountLimits::MAXIMUM_CITY_OR_REGION_LENGTH);
            $table->string('region', UserAccountLimits::MAXIMUM_CITY_OR_REGION_LENGTH)->nullable();
            $table->string('postal_code', UserAccountLimits::MAXIMUM_POSTAL_CODE_LENGTH)->nullable();
            $table->char('country_code', 2);
            $table->timestamps();
            $table->index(['user_id', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};

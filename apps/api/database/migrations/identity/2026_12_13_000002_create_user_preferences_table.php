<?php

declare(strict_types=1);

use App\Constants\UserAccountLimits;
use App\Constants\UserPreferenceDefaults;
use App\Enums\UserDisplayTheme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('language', UserAccountLimits::MAXIMUM_LANGUAGE_LENGTH)->default(UserPreferenceDefaults::LANGUAGE);
            $table->string('display_theme', UserAccountLimits::MAXIMUM_DISPLAY_THEME_LENGTH)->default(UserDisplayTheme::System->value);
            $table->boolean('email_notifications')->default(UserPreferenceDefaults::EMAIL_NOTIFICATIONS);
            $table->boolean('push_notifications')->default(UserPreferenceDefaults::PUSH_NOTIFICATIONS);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};

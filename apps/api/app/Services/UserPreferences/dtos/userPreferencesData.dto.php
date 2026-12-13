<?php

declare(strict_types=1);

namespace App\Services\UserPreferences\Dtos;

use App\Constants\UserPreferenceDefaults;
use App\Enums\UserDisplayTheme;

final readonly class UserPreferencesData
{
    public function __construct(
        public string $language = UserPreferenceDefaults::LANGUAGE,
        public UserDisplayTheme $displayTheme = UserDisplayTheme::System,
        public bool $emailNotifications = UserPreferenceDefaults::EMAIL_NOTIFICATIONS,
        public bool $pushNotifications = UserPreferenceDefaults::PUSH_NOTIFICATIONS,
    ) {
    }
}

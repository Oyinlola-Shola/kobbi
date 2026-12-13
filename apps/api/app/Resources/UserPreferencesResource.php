<?php

declare(strict_types=1);

namespace App\Resources;

use App\Services\UserPreferences\Dtos\UserPreferencesData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class UserPreferencesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $preferences = $this->resource;
        assert($preferences instanceof UserPreferencesData);

        return [
            'language' => $preferences->language,
            'displayTheme' => $preferences->displayTheme->value,
            'emailNotifications' => $preferences->emailNotifications,
            'pushNotifications' => $preferences->pushNotifications,
        ];
    }
}

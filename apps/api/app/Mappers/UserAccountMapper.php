<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Constants\UserAccountFields;
use App\Models\UserPreference;
use App\Services\UserAddresses\Dtos\UserAddressData;
use App\Services\UserPreferences\Dtos\UpdateUserPreferencesData;
use App\Services\UserPreferences\Dtos\UserPreferencesData;

final class UserAccountMapper
{
    public function toAddressDatabaseAttributes(UserAddressData $data): array
    {
        return $this->mapFields($data->fields, UserAccountFields::ADDRESS_COLUMNS);
    }

    public function toPreferenceDatabaseAttributes(UpdateUserPreferencesData $data): array
    {
        return $this->mapFields($data->fields, UserAccountFields::PREFERENCE_COLUMNS);
    }

    public function toUserPreferencesData(UserPreference $preferences): UserPreferencesData
    {
        return new UserPreferencesData(
            $preferences->language,
            $preferences->display_theme,
            $preferences->email_notifications,
            $preferences->push_notifications,
        );
    }

    private function mapFields(array $fields, array $columns): array
    {
        $attributes = [];

        foreach ($columns as $requestField => $column) {
            if (array_key_exists($requestField, $fields)) {
                $attributes[$column] = $fields[$requestField];
            }
        }

        return $attributes;
    }
}

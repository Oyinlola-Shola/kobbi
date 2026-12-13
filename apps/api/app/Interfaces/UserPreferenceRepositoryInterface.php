<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Services\UserPreferences\Dtos\UpdateUserPreferencesData;
use App\Services\UserPreferences\Dtos\UserPreferencesData;

interface UserPreferenceRepositoryInterface
{
    public function findUserPreferences(string $userId): ?UserPreferencesData;

    public function updateUserPreferences(string $userId, UpdateUserPreferencesData $data): UserPreferencesData;
}

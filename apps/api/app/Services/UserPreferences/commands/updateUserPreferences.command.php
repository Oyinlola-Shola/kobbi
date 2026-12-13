<?php

declare(strict_types=1);

namespace App\Services\UserPreferences\Commands;

use App\Interfaces\UserPreferenceRepositoryInterface;
use App\Services\UserPreferences\Dtos\UpdateUserPreferencesData;
use App\Services\UserPreferences\Dtos\UserPreferencesData;

final readonly class UpdateUserPreferencesCommand
{
    public function __construct(private UserPreferenceRepositoryInterface $preferences)
    {
    }

    public function updateUserPreferences(string $userId, UpdateUserPreferencesData $data): UserPreferencesData
    {
        return $this->preferences->updateUserPreferences($userId, $data);
    }
}

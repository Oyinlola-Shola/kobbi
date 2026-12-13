<?php

declare(strict_types=1);

namespace App\Services\UserPreferences\Queries;

use App\Interfaces\UserPreferenceRepositoryInterface;
use App\Services\UserPreferences\Dtos\UserPreferencesData;

final readonly class GetUserPreferencesQuery
{
    public function __construct(private UserPreferenceRepositoryInterface $preferences)
    {
    }

    public function getUserPreferences(string $userId): UserPreferencesData
    {
        return $this->preferences->findUserPreferences($userId) ?? new UserPreferencesData();
    }
}

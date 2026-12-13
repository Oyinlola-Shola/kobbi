<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\UserPreferenceRepositoryInterface;
use App\Mappers\UserAccountMapper;
use App\Models\UserPreference;
use App\Services\UserPreferences\Dtos\UpdateUserPreferencesData;
use App\Services\UserPreferences\Dtos\UserPreferencesData;

final class EloquentUserPreferenceRepository implements UserPreferenceRepositoryInterface
{
    public function __construct(private readonly UserAccountMapper $mapper)
    {
    }

    public function findUserPreferences(string $userId): ?UserPreferencesData
    {
        $preferences = UserPreference::query()->find($userId);

        return $preferences === null ? null : $this->mapper->toUserPreferencesData($preferences);
    }

    public function updateUserPreferences(string $userId, UpdateUserPreferencesData $data): UserPreferencesData
    {
        $attributes = $this->mapper->toPreferenceDatabaseAttributes($data);
        UserPreference::query()->upsert(
            [['user_id' => $userId, ...$attributes]],
            ['user_id'],
            array_keys($attributes),
        );

        return $this->mapper->toUserPreferencesData(UserPreference::query()->findOrFail($userId));
    }
}

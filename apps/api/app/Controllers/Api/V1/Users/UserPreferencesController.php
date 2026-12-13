<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Resources\UserPreferencesResource;
use App\Services\UserPreferences\Commands\UpdateUserPreferencesCommand;
use App\Services\UserPreferences\Dtos\UpdateUserPreferencesData;
use App\Services\UserPreferences\Queries\GetUserPreferencesQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\UpdateUserPreferencesRequest;

final class UserPreferencesController extends Controller
{
    public function show(OwnAccountRequest $request, GetUserPreferencesQuery $query): UserPreferencesResource
    {
        return new UserPreferencesResource($query->getUserPreferences($request->authenticatedUser()->id));
    }

    public function update(UpdateUserPreferencesRequest $request, UpdateUserPreferencesCommand $command): UserPreferencesResource
    {
        return new UserPreferencesResource($command->updateUserPreferences(
            $request->authenticatedUser()->id,
            new UpdateUserPreferencesData($request->validated()),
        ));
    }
}

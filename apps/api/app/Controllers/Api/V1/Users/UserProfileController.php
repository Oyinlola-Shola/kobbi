<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Resources\UserResource;
use App\Services\Users\Commands\UpdateUserCommand;
use App\Services\Users\Dtos\UpdateUserData;
use App\Validators\UpdateUserProfileRequest;

final class UserProfileController extends Controller
{
    public function update(UpdateUserProfileRequest $request, UpdateUserCommand $command): UserResource
    {
        $fields = $request->validated();

        return new UserResource($command->updateUser(
            $request->authenticatedUser(),
            new UpdateUserData(name: $fields['name'] ?? null, emailAddress: $fields['email'] ?? null),
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Users\Commands;

use App\Exceptions\EmailAddressAlreadyRegisteredException;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Users\Dtos\UpdateUserData;

final readonly class UpdateUserCommand
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function updateUser(User $user, UpdateUserData $updateUserData): User
    {
        if ($updateUserData->emailAddress !== null && $updateUserData->emailAddress !== $user->email) {
            $existingUser = $this->userRepository->findUserByEmail($updateUserData->emailAddress);

            if ($existingUser !== null) {
                throw new EmailAddressAlreadyRegisteredException();
            }
        }

        return $this->userRepository->updateUser($user, $updateUserData);
    }
}

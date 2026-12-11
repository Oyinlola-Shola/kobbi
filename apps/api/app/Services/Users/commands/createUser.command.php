<?php

declare(strict_types=1);

namespace App\Services\Users\Commands;

use App\Exceptions\EmailAddressAlreadyRegisteredException;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Users\Dtos\CreateUserData;

final readonly class CreateUserCommand
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function createUser(CreateUserData $createUserData): User
    {
        if ($this->userRepository->findUserByEmail($createUserData->emailAddress) !== null) {
            throw new EmailAddressAlreadyRegisteredException();
        }

        return $this->userRepository->createUser($createUserData);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Users\Commands;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;

final readonly class DeleteUserCommand
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function deleteUser(User $user): void
    {
        $this->userRepository->deleteUser($user);
    }
}

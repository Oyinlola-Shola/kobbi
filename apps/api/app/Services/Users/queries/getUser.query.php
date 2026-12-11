<?php

declare(strict_types=1);

namespace App\Services\Users\Queries;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;

final readonly class GetUserQuery
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function getUser(string $userId): ?User
    {
        return $this->userRepository->findUserById($userId);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Users\Queries;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;

final readonly class GetUserByEmailQuery
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function getUserByEmail(string $emailAddress): ?User
    {
        return $this->userRepository->findUserByEmail(trim($emailAddress));
    }
}

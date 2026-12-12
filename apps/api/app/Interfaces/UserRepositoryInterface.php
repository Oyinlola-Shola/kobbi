<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use App\Services\Users\Dtos\CreateUserData;
use App\Services\Users\Dtos\UpdateUserData;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface UserRepositoryInterface
{
    public function createUser(CreateUserData $createUserData): User;

    public function updateUser(User $user, UpdateUserData $updateUserData): User;

    public function deleteUser(User $user): void;

    public function findUserById(string $userId): ?User;

    public function findUserByEmail(string $emailAddress): ?User;

    public function rehashPasswordIfNeeded(User $user, #[\SensitiveParameter] string $password): void;

    public function createAuthenticationToken(User $user, string $deviceName): string;

    public function revokeAuthenticationToken(User $user): void;

    public function getUsersOrderedByCreationDate(int $numberOfUsersPerPage): CursorPaginator;
}

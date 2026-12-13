<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\EmailAddressAlreadyRegisteredException;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Users\Dtos\CreateUserData;
use App\Services\Users\Dtos\UpdateUserData;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function createUser(CreateUserData $createUserData): User
    {
        return User::query()->create([
            'name' => $createUserData->name,
            'email' => $createUserData->emailAddress,
            'password' => $createUserData->plainTextPassword,
        ]);
    }

    public function updateUser(User $user, UpdateUserData $updateUserData): User
    {
        try {
            return DB::transaction(function () use ($user, $updateUserData): User {
                $user = User::query()->lockForUpdate()->findOrFail($user->id);
                $user->fill(array_filter([
                    'name' => $updateUserData->name,
                    'email' => $updateUserData->emailAddress,
                ], static fn (?string $value): bool => $value !== null));

                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                    DB::table('account_credentials')->where('user_id', $user->id)->delete();
                }

                $user->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw new EmailAddressAlreadyRegisteredException();
        }
    }

    public function deleteUser(User $user): void
    {
        $user->tokens()->delete();
        $user->delete();
    }

    public function findUserById(string $userId): ?User
    {
        return User::query()->find($userId);
    }

    public function findUserByEmail(string $emailAddress): ?User
    {
        return User::query()->where('email', mb_strtolower($emailAddress))->first();
    }

    public function rehashPasswordIfNeeded(User $user, #[\SensitiveParameter] string $password): void
    {
        if (Hash::needsRehash($user->password)) {
            $user->password = $password;
            $user->save();
        }
    }

    public function createAuthenticationToken(User $user, string $deviceName): string
    {
        return $user->createToken($deviceName, ['*'], now()->addDays(30))->plainTextToken;
    }

    public function revokeAuthenticationToken(User $user): void
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    public function getUsersOrderedByCreationDate(int $numberOfUsersPerPage): CursorPaginator
    {
        return User::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($numberOfUsersPerPage);
    }
}

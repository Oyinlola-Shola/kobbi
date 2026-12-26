<?php

declare(strict_types=1);

namespace App\Services\Authentication\Queries;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\PlatformRestrictionRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class VerifyCredentialsQuery
{
    public function __construct(private UserRepositoryInterface $users, private PlatformRestrictionRepositoryInterface $restrictions) {}

    public function verifyCredentials(string $email, #[\SensitiveParameter] string $password): User
    {
        $user = $this->users->findUserByEmail(trim($email));
        if ($user === null || ! Hash::check($password, $user->password) || $this->restrictions->isUserRestricted($user->id)) {
            throw ValidationException::withMessages(['email' => ValidationErrorMessage::THE_PROVIDED_CREDENTIALS_ARE_INCORRECT]);
        }

        return $user;
    }
}

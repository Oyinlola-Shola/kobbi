<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\AuthenticatorCodeVerifier;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final readonly class DisableAuthenticatorCommand
{
    public function __construct(
        private AuthenticatorRepositoryInterface $authenticators,
        private UserRepositoryInterface $users,
        private AuthenticatorCodeVerifier $verifier,
    ) {}

    public function disableAuthenticator(User $user, #[\SensitiveParameter] string $password, #[\SensitiveParameter] string $code): void
    {
        $this->authenticators->withUserLock($user, function () use ($user, $password, $code): void {
            $currentUser = $this->users->findUserById($user->id);
            if ($currentUser === null || ! Hash::check($password, $currentUser->password)
                || ! $this->authenticators->disable($currentUser, $this->verifier->forCode($code))) {
                throw ValidationException::withMessages(['code' => ValidationErrorMessage::THE_PASSWORD_OR_AUTHENTICATOR_CODE_IS_INVALID]);
            }
        });
    }
}

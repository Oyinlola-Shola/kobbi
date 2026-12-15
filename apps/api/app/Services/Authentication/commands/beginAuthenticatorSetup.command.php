<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

final readonly class BeginAuthenticatorSetupCommand
{
    public function __construct(
        private AuthenticatorRepositoryInterface $authenticators,
        private UserRepositoryInterface $users,
        private Google2FA $totp,
    ) {}

    public function beginAuthenticatorSetup(User $user, #[\SensitiveParameter] string $password): array
    {
        return $this->authenticators->withUserLock($user, function () use ($user, $password): array {
            $currentUser = $this->users->findUserById($user->id);
            if ($currentUser === null || ! Hash::check($password, $currentUser->password)) {
                throw ValidationException::withMessages(['password' => ValidationErrorMessage::THE_PROVIDED_PASSWORD_IS_INCORRECT]);
            }
            $secret = $this->totp->generateSecretKey(32);
            abort_unless($this->authenticators->beginSetup($currentUser, $secret), 409, ValidationErrorMessage::AUTHENTICATOR_IS_ALREADY_ENABLED);

            return ['secret' => $secret, 'uri' => $this->totp->getQRCodeUrl('Kobbi', $currentUser->email, $secret)];
        });
    }
}

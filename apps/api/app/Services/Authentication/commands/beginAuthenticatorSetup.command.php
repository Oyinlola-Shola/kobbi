<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Errors\AuthenticatorAlreadyEnabledException;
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
                throw ValidationException::withMessages(['password' => 'The provided password is incorrect.']);
            }
            $secret = $this->totp->generateSecretKey(32);
            if (! $this->authenticators->beginSetup($currentUser, $secret)) {
                throw new AuthenticatorAlreadyEnabledException();
            }

            return ['secret' => $secret, 'uri' => $this->totp->getQRCodeUrl('Kobbi', $currentUser->email, $secret)];
        });
    }
}

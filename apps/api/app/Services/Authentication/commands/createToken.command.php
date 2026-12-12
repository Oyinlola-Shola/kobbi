<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;

final readonly class CreateTokenCommand
{
    public function __construct(
        private UserRepositoryInterface $users,
        private VerifyCredentialsQuery $credentials,
        private AuthenticatorRepositoryInterface $authenticators,
        private VerifyAuthenticatorCommand $verifyAuthenticator,
    ) {}

    public function createToken(string $email, #[\SensitiveParameter] string $password, string $deviceName, #[\SensitiveParameter] ?string $code = null): string
    {
        $user = $this->credentials->verifyCredentials($email, $password);

        return $this->authenticators->withUserLock($user, function () use ($email, $password, $deviceName, $code): string {
            $user = $this->credentials->verifyCredentials($email, $password);
            $this->verifyAuthenticator->verifyAuthenticator($user, $code);
            $this->users->rehashPasswordIfNeeded($user, $password);

            return $this->users->createAuthenticationToken($user, $deviceName);
        });
    }
}

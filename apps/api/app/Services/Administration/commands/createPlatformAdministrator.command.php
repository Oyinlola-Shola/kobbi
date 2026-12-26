<?php

declare(strict_types=1);

namespace App\Services\Administration\Commands;

use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Interfaces\PlatformAdministratorRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Commands\VerifyAuthenticatorCommand;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;

final readonly class CreatePlatformAdministratorCommand
{
    public function __construct(private PlatformAdministratorRepositoryInterface $administrators,
        private AuthenticatorRepositoryInterface $authenticators, private VerifyCredentialsQuery $credentials,
        private VerifyAuthenticatorCommand $verify) {}

    public function createPlatformAdministrator(User $actor, string $userId, string $reason,
        #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $code): User
    {
        $this->administrators->authorize($actor);

        return $this->authenticators->withUserLock($actor, function () use ($actor, $userId, $reason, $password, $code): User {
            $current = $this->credentials->verifyCredentials($actor->email, $password);
            $this->verify->verifyAuthenticator($current, $code);

            return $this->administrators->create($current, $userId, $reason);
        });
    }
}

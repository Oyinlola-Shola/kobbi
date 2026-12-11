<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Interfaces\UserRepositoryInterface;
use App\Services\Authentication\Queries\VerifyCredentialsQuery;

final readonly class CreateTokenCommand
{
    public function __construct(private UserRepositoryInterface $users, private VerifyCredentialsQuery $credentials) {}

    public function createToken(string $email, #[\SensitiveParameter] string $password, string $deviceName): string
    {
        return $this->users->createAuthenticationToken($this->credentials->verifyCredentials($email, $password), $deviceName);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\AuthenticatorCodeVerifier;
use Illuminate\Validation\ValidationException;

final readonly class VerifyAuthenticatorCommand
{
    public function __construct(
        private AuthenticatorRepositoryInterface $authenticators,
        private AuthenticatorCodeVerifier $verifier,
    ) {}

    public function verifyAuthenticator(User $user, #[\SensitiveParameter] ?string $code): void
    {
        if (! $this->authenticators->verifyIfEnabled($user, $this->verifier->forCode($code))) {
            throw ValidationException::withMessages(['code' => ValidationErrorMessage::A_VALID_AUTHENTICATOR_CODE_IS_REQUIRED]);
        }
    }
}

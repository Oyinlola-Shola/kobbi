<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AuthenticatorRepositoryInterface;
use App\Models\User;
use App\Services\Authentication\Utils\AuthenticatorCodeVerifier;
use Illuminate\Validation\ValidationException;

final readonly class ConfirmAuthenticatorSetupCommand
{
    public function __construct(
        private AuthenticatorRepositoryInterface $authenticators,
        private AuthenticatorCodeVerifier $verifier,
    ) {}

    public function confirmAuthenticatorSetup(User $user, #[\SensitiveParameter] string $code): void
    {
        if (! $this->authenticators->confirmSetup($user, $this->verifier->forCode($code))) {
            throw ValidationException::withMessages(['code' => ValidationErrorMessage::THE_CODE_IS_INVALID_OR_SETUP_HAS_EXPIRED]);
        }
    }
}

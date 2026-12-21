<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AccountCredentialRepositoryInterface;
use Illuminate\Validation\ValidationException;

final readonly class ResetPasswordCommand
{
    public function __construct(private AccountCredentialRepositoryInterface $credentials) {}

    public function resetPassword(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): void
    {
        if (! $this->credentials->resetPassword($email, $token, $password)) {
            throw ValidationException::withMessages(['token' => ValidationErrorMessage::ACCOUNT_LINK_INVALID]);
        }
    }
}

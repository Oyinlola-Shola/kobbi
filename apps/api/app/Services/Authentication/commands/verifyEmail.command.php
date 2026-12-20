<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AccountCredentialRepositoryInterface;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class VerifyEmailCommand
{
    public function __construct(private AccountCredentialRepositoryInterface $credentials) {}

    public function verifyEmail(User $user, #[\SensitiveParameter] string $token): void
    {
        if (! $this->credentials->verifyEmail($user, $token)) {
            throw ValidationException::withMessages(['token' => ValidationErrorMessage::ACCOUNT_LINK_INVALID]);
        }
    }
}

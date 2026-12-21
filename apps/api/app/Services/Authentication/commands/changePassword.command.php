<?php

declare(strict_types=1);

namespace App\Services\Authentication\Commands;

use App\Errors\ValidationErrorMessage;
use App\Interfaces\AccountCredentialRepositoryInterface;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final readonly class ChangePasswordCommand
{
    public function __construct(private AccountCredentialRepositoryInterface $credentials) {}

    public function changePassword(User $user, #[\SensitiveParameter] string $currentPassword, #[\SensitiveParameter] string $newPassword): void
    {
        if (! $this->credentials->changePassword($user, $currentPassword, $newPassword)) {
            throw ValidationException::withMessages(['currentPassword' => ValidationErrorMessage::THE_CURRENT_PASSWORD_IS_INCORRECT]);
        }
    }
}

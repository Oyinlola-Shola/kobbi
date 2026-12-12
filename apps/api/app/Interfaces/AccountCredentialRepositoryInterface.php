<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;

interface AccountCredentialRepositoryInterface
{
    public function issue(User $user, string $purpose, string $token, int $minutes): bool;

    public function verifyEmail(User $user, string $token): bool;

    public function resetPassword(string $email, string $token, string $password): bool;

    public function changePassword(User $user, string $currentPassword, string $newPassword): bool;
}

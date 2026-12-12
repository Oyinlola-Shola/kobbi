<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;

interface AuthenticationSessionRepositoryInterface
{
    public function register(User $user, string $sessionId, ?string $userAgent, ?string $ipAddress): void;

    public function isActive(User $user, string $sessionId): bool;

    public function listSessions(User $user, ?string $currentSessionId): array;

    public function revoke(User $user, string $sessionId): bool;

    public function revokeCurrent(User $user, string $sessionId): void;

    public function revokeAll(User $user): void;
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\User;
use Closure;

interface AuthenticatorRepositoryInterface
{
    public function withUserLock(User $user, Closure $operation): mixed;

    public function beginSetup(User $user, string $secret): bool;

    public function confirmSetup(User $user, Closure $verify): bool;

    public function verifyIfEnabled(User $user, Closure $verify): bool;

    public function disable(User $user, Closure $verify): bool;
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\PlatformPermission;
use App\Models\User;

interface PlatformAccessRepositoryInterface
{
    public function hasPermission(User $user, PlatformPermission $permission): bool;

    public function provisionInitialSuperadmin(string $email, string $reason): User;

    public function grantPermission(User $actor, string $targetUserId, PlatformPermission $permission, string $reason): void;
}

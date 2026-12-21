<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Enums\PlatformPermission;
use App\Interfaces\PlatformAdministrationRepositoryInterface;
use App\Models\User;

final readonly class VerifyPlatformPermissionQuery
{
    public function __construct(private PlatformAdministrationRepositoryInterface $administration) {}

    public function verifyPlatformPermission(User $user, PlatformPermission $permission): bool
    {
        return $this->administration->hasPlatformPermission($user->id, $permission);
    }
}

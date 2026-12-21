<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Enums\PlatformPermission;
use App\Interfaces\PlatformAccessRepositoryInterface;
use App\Models\User;

final readonly class VerifyPlatformPermissionQuery
{
    public function __construct(private PlatformAccessRepositoryInterface $platformAccessRepository)
    {
    }

    public function verifyPlatformPermission(User $user, PlatformPermission $permission): bool
    {
        return $this->platformAccessRepository->hasPermission($user, $permission);
    }
}

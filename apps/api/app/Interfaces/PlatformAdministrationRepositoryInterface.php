<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\PlatformPermission;

interface PlatformAdministrationRepositoryInterface
{
    public function hasPlatformPermission(string $userId, PlatformPermission $permission): bool;

    public function dismissOrderDispute(string $disputeId, string $actorId, string $reason): array;

    public function getAdministrativeDisputes(): array;

    public function getAdministrativeDispute(string $disputeId): array;
}

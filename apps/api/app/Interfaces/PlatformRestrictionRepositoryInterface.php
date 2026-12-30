<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\RestrictionAction;
use App\Enums\RestrictionTarget;
use App\Models\User;

interface PlatformRestrictionRepositoryInterface
{
    public function isUserRestricted(string $userId): bool;

    public function isStoreRestricted(string $storeId): bool;

    public function apply(User $actor, RestrictionTarget $target, string $targetId, RestrictionAction $action, string $reason): array;
}

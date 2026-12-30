<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\StorePermission;
use App\Models\Store;
use App\Models\User;

interface StoreAccessRepositoryInterface
{
    public function verifyStoreMemberHasPermission(User $user, string $storeId, StorePermission $permission, bool $lock = false): Store;

    public function permissions(User $user, string $storeId): array;
}

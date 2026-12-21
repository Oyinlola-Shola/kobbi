<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Queries;

use App\Enums\StorePermission;
use App\Interfaces\StoreMemberRepositoryInterface;
use App\Models\User;

final readonly class VerifyStoreMemberHasPermissionQuery
{
    public function __construct(private StoreMemberRepositoryInterface $members) {}

    public function verifyStoreMemberHasPermission(string $storeId, User $user, StorePermission $permission): bool
    {
        return $this->members->verifyStoreMemberHasPermission($storeId, $user, $permission);
    }
}

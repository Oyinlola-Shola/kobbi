<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Queries;

use App\Interfaces\StoreMemberRepositoryInterface;
use App\Models\User;

final readonly class CanAssignStoreMemberRoleQuery
{
    public function __construct(private StoreMemberRepositoryInterface $members) {}

    public function canAssignStoreMemberRole(string $storeId, User $actor, string $role): bool
    {
        return $this->members->canAssignStoreMemberRole($storeId, $actor, $role);
    }
}

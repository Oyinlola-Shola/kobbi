<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Commands;

use App\Interfaces\StoreMemberRepositoryInterface;
use App\Models\StoreMember;

final readonly class ChangeStoreMemberRoleCommand
{
    public function __construct(private StoreMemberRepositoryInterface $members) {}

    public function changeStoreMemberRole(string $storeId, string $memberId, string $role): StoreMember
    {
        return $this->members->changeStoreMemberRole($storeId, $memberId, $role);
    }
}

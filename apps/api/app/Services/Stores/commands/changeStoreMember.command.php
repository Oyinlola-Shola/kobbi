<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;
use App\Models\StoreMember;

final readonly class ChangeStoreMemberCommand
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function changeStoreMember(User $user, string $storeId, string $memberId, ?string $roleId): StoreMember
    {
        return $this->repository->changeMember($user, $storeId, $memberId, $roleId);
    }
}

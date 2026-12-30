<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;

final readonly class InviteStoreMemberCommand
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function inviteStoreMember(User $user, string $storeId, string $roleId, string $email): array
    {
        return $this->repository->invite($user, $storeId, $roleId, $email);
    }
}

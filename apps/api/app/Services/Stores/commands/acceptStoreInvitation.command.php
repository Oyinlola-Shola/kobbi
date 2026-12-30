<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;
use App\Models\StoreMember;

final readonly class AcceptStoreInvitationCommand
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function acceptStoreInvitation(User $user, ?string $storeId, string $token): StoreMember
    {
        return $this->repository->accept($user, $token, $storeId);
    }
}

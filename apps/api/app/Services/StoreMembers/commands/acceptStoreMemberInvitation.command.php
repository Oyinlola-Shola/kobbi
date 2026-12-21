<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Commands;

use App\Interfaces\StoreMemberInvitationRepositoryInterface;
use App\Models\StoreMember;
use App\Models\User;

final readonly class AcceptStoreMemberInvitationCommand
{
    public function __construct(private StoreMemberInvitationRepositoryInterface $invitations)
    {
    }

    public function acceptStoreMemberInvitation(string $storeId, User $user, string $token): StoreMember
    {
        return $this->invitations->acceptStoreMemberInvitation(
            $storeId,
            $user,
            hash('sha256', $token),
        );
    }
}

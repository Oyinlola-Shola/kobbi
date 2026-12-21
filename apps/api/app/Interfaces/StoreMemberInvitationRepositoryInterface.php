<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\StoreMemberInvitation;
use App\Models\StoreMember;
use App\Models\User;
use Illuminate\Support\Carbon;

interface StoreMemberInvitationRepositoryInterface
{
    public function createStoreMemberInvitation(
        string $storeId,
        User $inviter,
        string $email,
        string $role,
        string $tokenHash,
        Carbon $expiresAt,
    ): StoreMemberInvitation;

    public function acceptStoreMemberInvitation(string $storeId, User $user, string $tokenHash): StoreMember;

    public function deleteStoreMemberInvitation(string $invitationId): void;
}

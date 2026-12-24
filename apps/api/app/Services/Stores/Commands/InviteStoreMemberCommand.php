<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Models\User;

final class InviteStoreMemberCommand
{
    public function inviteStoreMember(User $user, array $data): void
    {
        // Send invitation; placeholder implementation.
    }
}

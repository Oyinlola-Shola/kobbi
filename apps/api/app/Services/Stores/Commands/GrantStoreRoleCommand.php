<?php

declare(strict_types=1);

namespace App\Services\Stores\Commands;

use App\Models\User;

final class GrantStoreRoleCommand
{
    public function grantStoreRole(User $user, array $data): void
    {
        // Persist role assignment; placeholder implementation.
    }
}

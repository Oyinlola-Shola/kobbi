<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Models\User;

final class ListStoreMembersQuery
{
    public function listStoreMembers(User $user): array
    {
        return [
            'members' => [],
            'owner' => $user->id,
        ];
    }
}

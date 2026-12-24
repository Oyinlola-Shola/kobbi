<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Models\User;

final class ListStoreRolesQuery
{
    public function listStoreRoles(User $user): array
    {
        return [
            'available_roles' => ['owner', 'manager', 'staff'],
            'assigned_roles' => [],
        ];
    }
}

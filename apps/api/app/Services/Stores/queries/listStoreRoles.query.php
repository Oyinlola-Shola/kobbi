<?php

declare(strict_types=1);

namespace App\Services\Stores\Queries;

use App\Interfaces\StoreManagementRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListStoreRolesQuery
{
    public function __construct(private StoreManagementRepositoryInterface $repository) {}

    public function listStoreRoles(User $user, string $storeId): Collection
    {
        return $this->repository->roles($user, $storeId);
    }
}

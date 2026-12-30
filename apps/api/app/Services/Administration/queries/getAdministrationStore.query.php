<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\AdministrationReadRepositoryInterface;
use App\Models\User;
use App\Models\Store;

final readonly class GetAdministrationStoreQuery
{
    public function __construct(private AdministrationReadRepositoryInterface $repository) {}

    public function getAdministrationStore(User $actor, string $storeId): Store
    {
        return $this->repository->store($actor, $storeId);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\AdministrationReadRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListAdministrationStoresQuery
{
    public function __construct(private AdministrationReadRepositoryInterface $repository) {}

    public function listAdministrationStores(User $actor, int $perPage): CursorPaginator
    {
        return $this->repository->stores($actor, $perPage);
    }
}

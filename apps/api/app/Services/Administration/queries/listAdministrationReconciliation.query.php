<?php

declare(strict_types=1);

namespace App\Services\Administration\Queries;

use App\Interfaces\AdministrationReadRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;

final readonly class ListAdministrationReconciliationQuery
{
    public function __construct(private AdministrationReadRepositoryInterface $repository) {}

    public function listAdministrationReconciliation(User $actor, int $perPage): CursorPaginator
    {
        return $this->repository->reconciliation($actor, $perPage);
    }
}

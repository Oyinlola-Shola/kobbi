<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Queries;

use App\Interfaces\StoreMemberRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final readonly class GetStoreMembersQuery
{
    public function __construct(private StoreMemberRepositoryInterface $members) {}

    public function getStoreMembers(string $storeId): Collection
    {
        return $this->members->getStoreMembers($storeId);
    }

}

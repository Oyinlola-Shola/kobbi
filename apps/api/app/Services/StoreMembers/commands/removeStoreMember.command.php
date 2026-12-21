<?php

declare(strict_types=1);

namespace App\Services\StoreMembers\Commands;

use App\Interfaces\StoreMemberRepositoryInterface;

final readonly class RemoveStoreMemberCommand
{
    public function __construct(private StoreMemberRepositoryInterface $members) {}

    public function removeStoreMember(string $storeId, string $memberId): void
    {
        $this->members->removeStoreMember($storeId, $memberId);
    }
}

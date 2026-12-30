<?php

declare(strict_types=1);

namespace App\Services\VirtualAccounts;

use App\Enums\StorePermission;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreAccessRepositoryInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Models\User;

final readonly class StoreVirtualAccountAccess
{
    public function __construct(private StoreAccessRepositoryInterface $access, private StoreConnectedAccountRepositoryInterface $accounts) {}

    public function reference(User $actor, string $storeId, StorePermission $permission): string
    {
        $this->access->verifyStoreMemberHasPermission($actor, $storeId, $permission);
        $reference = $this->accounts->findForStore($storeId)?->provider_account_reference;
        if (! is_string($reference) || $reference === '') {
            throw new RequestConflictException();
        }

        return $reference;
    }
}

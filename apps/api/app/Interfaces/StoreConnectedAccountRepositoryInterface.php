<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\Store;
use App\Models\StoreConnectedAccount;
use App\Models\User;

interface StoreConnectedAccountRepositoryInterface
{
    public function findStoreForSelling(string $storeId): Store;

    public function hasApprovedVerification(string $storeId): bool;

    public function findOwnedStore(string $storeId, User $owner): Store;

    public function findForStore(string $storeId): ?StoreConnectedAccount;

    public function claimProvisioning(Store $store, User $owner, string $country): bool;

    public function recordProvisionedAccount(string $storeId, string $providerReference): void;

    public function claimPayoutSetup(string $storeId): bool;
}

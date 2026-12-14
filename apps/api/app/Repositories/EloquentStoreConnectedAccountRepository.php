<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreAccountProvisioningStatus;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Models\Store;
use App\Models\StoreConnectedAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentStoreConnectedAccountRepository implements StoreConnectedAccountRepositoryInterface
{
    public function findOwnedStore(string $storeId, User $owner): Store
    {
        return Store::query()->whereKey($storeId)->where('owner_user_id', $owner->id)
            ->whereHas('memberships', static function ($query) use ($owner): void {
                $query->where('user_id', $owner->id)->where('role', StoreMemberRole::Owner)
                    ->where('status', StoreMemberStatus::Active);
            })->firstOrFail();
    }

    public function findForStore(string $storeId): ?StoreConnectedAccount
    {
        return StoreConnectedAccount::query()->where('store_id', $storeId)->first();
    }

    public function claimProvisioning(Store $store, User $owner, string $country): bool
    {
        return DB::transaction(function () use ($store, $owner, $country): bool {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            if ($this->findForStore($store->id) !== null) {
                return false;
            }

            StoreConnectedAccount::query()->create([
                'store_id' => $store->id,
                'provisioning_status' => StoreAccountProvisioningStatus::Provisioning,
                'idempotency_key' => 'kobbi-store-account-'.$store->id,
                'contact_email' => $owner->email,
                'display_name' => $store->name,
                'country' => $country,
            ]);

            return true;
        });
    }

    public function recordProvisionedAccount(string $storeId, string $providerReference): void
    {
        StoreConnectedAccount::query()->where('store_id', $storeId)
            ->where('provisioning_status', StoreAccountProvisioningStatus::Provisioning->value)
            ->whereNull('provider_account_reference')
            ->firstOrFail()
            ->update([
                'provider_account_reference' => $providerReference,
                'provisioning_status' => StoreAccountProvisioningStatus::Provisioned,
            ]);
    }

    public function claimPayoutSetup(string $storeId): bool
    {
        return StoreConnectedAccount::query()->where('store_id', $storeId)
            ->whereNull('payout_setup_attempted_at')
            ->update(['payout_setup_attempted_at' => now()]) === 1;
    }
}

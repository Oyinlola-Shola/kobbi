<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentStoreOpeningPaymentRepository implements StoreOpeningPaymentRepositoryInterface
{
    public function claim(User $owner, string $storeId, int $amount): object
    {
        return DB::transaction(function () use ($owner, $storeId, $amount): object {
            $this->authorize($owner, $storeId, true);
            $existing = DB::table('store_opening_payments')->where('store_id', $storeId)->where('status', '<>', 'expired')->first();
            if ($existing !== null) {
                return $existing;
            }
            $id = (string) Str::uuid();
            DB::table('store_opening_payments')->insert(['id' => $id, 'store_id' => $storeId,
                'requested_by' => $owner->id, 'amount_minor' => $amount, 'currency' => 'NGN',
                'status' => 'initializing', 'created_at' => now(), 'updated_at' => now()]);

            return $this->lock($id);
        });
    }

    public function owned(User $owner, string $storeId): ?object
    {
        $this->authorize($owner, $storeId);

        return DB::table('store_opening_payments')->where('store_id', $storeId)->where('status', '<>', 'expired')->first();
    }

    public function saveCheckout(string $id, string $reference, string $url): object
    {
        return DB::transaction(function () use ($id, $reference, $url): object {
            $current = $this->lock($id);
            if ($current->checkout_reference !== null) {
                if ($current->checkout_reference !== $reference) {
                    throw new RequestConflictException();
                }

                return $current;
            }
            DB::table('store_opening_payments')->where('id', $id)->where('status', 'initializing')
                ->update(['checkout_reference' => $reference, 'checkout_url' => $url, 'status' => 'pending', 'updated_at' => now()]);

            return $this->lock($id);
        });
    }

    public function checkout(string $reference): ?object
    {
        return DB::table('store_opening_payments')->where('checkout_reference', $reference)->first();
    }

    public function expireCheckout(string $id): void
    {
        DB::table('store_opening_payments')->where('id', $id)->where('status', 'pending')
            ->update(['status' => 'expired', 'checkout_url' => null, 'updated_at' => now()]);
    }

    public function ownsCheckout(string $reference): bool
    {
        return DB::table('store_opening_payments')->where('checkout_reference', $reference)->exists();
    }

    public function pending(int $limit): array
    {
        return DB::table('store_opening_payments')->where('status', 'pending')->orderBy('updated_at')->limit($limit)->get()->all();
    }

    public function markChecked(string $id): void
    {
        DB::table('store_opening_payments')->where('id', $id)->where('status', 'pending')->update(['updated_at' => now()]);
    }

    public function transaction(callable $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function lock(string $id): object
    {
        return DB::table('store_opening_payments')->where('id', $id)->lockForUpdate()->firstOrFail();
    }

    public function complete(string $id, string $payment, string $transaction): void
    {
        DB::table('store_opening_payments')->where('id', $id)->where('status', 'pending')
            ->update(['status' => 'paid', 'payment_reference' => $payment, 'ledger_transaction_id' => $transaction,
                'paid_at' => now(), 'checkout_url' => null, 'updated_at' => now()]);
    }

    public function isPaid(string $storeId): bool
    {
        return DB::table('store_opening_payments')->where('store_id', $storeId)->where('status', 'paid')->exists();
    }

    private function authorize(User $owner, string $storeId, bool $lock = false): void
    {
        $query = Store::query()->whereKey($storeId)->where('owner_user_id', $owner->id)
            ->whereHas('memberships', fn ($membership) => $membership->where('user_id', $owner->id)
                ->where('role', StoreMemberRole::Owner)->where('status', StoreMemberStatus::Active));
        if ($lock) {
            $query->lockForUpdate();
        }
        $query->firstOrFail();
    }
}

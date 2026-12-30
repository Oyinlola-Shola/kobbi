<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentStoreSubscriptionRepository implements StoreSubscriptionRepositoryInterface
{
    public function find(string $id): ?object
    {
        return DB::table('store_subscriptions')->where('id', $id)->first();
    }

    public function owned(User $owner, string $storeId): ?object
    {
        $this->authorize($owner, $storeId);

        return $this->current($storeId);
    }

    public function claim(User $owner, string $storeId, string $product, int $amount): object
    {
        return DB::transaction(function () use ($owner, $storeId, $product, $amount): object {
            $this->authorize($owner, $storeId, true);
            $current = $this->current($storeId);
            if ($current !== null) {
                return $current;
            }
            $id = (string) Str::uuid();
            DB::table('store_subscriptions')->insert(['id' => $id, 'store_id' => $storeId, 'requested_by' => $owner->id,
                'customer_email' => $owner->email, 'product_reference' => $product, 'amount_minor' => $amount,
                'currency' => 'USD', 'status' => 'initializing', 'created_at' => now(), 'updated_at' => now()]);

            return $this->lock($id);
        });
    }

    public function saveCheckout(string $id, string $reference, string $url): object
    {
        return DB::transaction(function () use ($id, $reference, $url): object {
            $current = $this->lock($id);
            if ($current->checkout_reference !== null && $current->checkout_reference !== $reference) {
                throw new RequestConflictException();
            }
            if ($current->status === 'initializing') {
                DB::table('store_subscriptions')->where('id', $id)->update(['checkout_reference' => $reference,
                    'checkout_url' => $url, 'status' => 'pending', 'updated_at' => now()]);
            }

            return $this->lock($id);
        });
    }

    public function synchronize(string $id, array $subscription): void
    {
        DB::transaction(function () use ($id, $subscription): void {
            $current = $this->lock($id);
            if ($current->subscription_reference !== null && $current->subscription_reference !== $subscription['id']) {
                throw new RequestConflictException();
            }
            if ($current->provider_event_at !== null && \Illuminate\Support\Carbon::parse($current->provider_event_at)->greaterThan($subscription['occurredAt'])) {
                return;
            }
            if ($current->status === 'canceled' && $subscription['status'] !== 'canceled') {
                throw new RequestConflictException();
            }
            DB::table('store_subscriptions')->where('id', $id)->update(['subscription_reference' => $subscription['id'],
                'customer_reference' => $subscription['customer'], 'status' => $subscription['status'],
                'period_end' => $subscription['periodEnd'], 'provider_event_at' => $subscription['occurredAt'], 'cancel_at_period_end' => $subscription['cancelAtPeriodEnd'],
                'checkout_url' => null, 'updated_at' => now()]);
        });
    }

    public function byProviderReference(string $reference): ?object
    {
        return DB::table('store_subscriptions')->where('subscription_reference', $reference)->first();
    }

    public function checkout(string $reference): ?object
    {
        return DB::table('store_subscriptions')->where('checkout_reference', $reference)->first();
    }

    public function expireCheckout(string $id): void
    {
        DB::table('store_subscriptions')->where('id', $id)->where('status', 'pending')->whereNull('subscription_reference')
            ->update(['status' => 'canceled', 'checkout_url' => null, 'updated_at' => now()]);
    }

    public function ownsCheckout(string $reference): bool
    {
        return DB::table('store_subscriptions')->where('checkout_reference', $reference)->exists();
    }

    public function recordPayment(string $subscription, string $payment, int $amount, int $fee, string $currency, callable $post): bool
    {
        return DB::transaction(function () use ($subscription, $payment, $amount, $fee, $currency, $post): bool {
            $this->lock($subscription);
            if (DB::table('store_subscription_payments')->where('payment_reference', $payment)->exists()) {
                return false;
            }
            $transaction = $post();
            DB::table('store_subscription_payments')->insert(['id' => (string) Str::uuid(), 'subscription_id' => $subscription,
                'payment_reference' => $payment, 'amount_minor' => $amount, 'fee_minor' => $fee, 'currency' => $currency,
                'ledger_transaction_id' => $transaction, 'created_at' => now()]);

            return true;
        });
    }

    public function isActive(string $storeId): bool
    {
        return DB::table('store_subscriptions')->where('store_id', $storeId)->where('status', 'active')
            ->where('period_end', '>', now())->exists();
    }

    private function current(string $storeId): ?object
    {
        return DB::table('store_subscriptions')->where('store_id', $storeId)->where('status', '<>', 'canceled')->first();
    }

    private function lock(string $id): object
    {
        return DB::table('store_subscriptions')->where('id', $id)->lockForUpdate()->firstOrFail();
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

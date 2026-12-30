<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\RequestConflictException;
use App\Interfaces\AdvertisingCheckoutRepositoryInterface;
use App\Models\AdvertisingCampaign;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentAdvertisingCheckoutRepository implements AdvertisingCheckoutRepositoryInterface
{
    public function findByKey(string $key): ?object
    {
        return DB::table('advertising_checkout_payments')->where('request_key', $key)->first();
    }

    public function claim(User $actor, AdvertisingCampaign $campaign, int $amount, string $key): object
    {
        $id = (string) Str::uuid();
        DB::table('advertising_checkout_payments')->insert(['id' => $id, 'campaign_id' => $campaign->id,
            'requested_by' => $actor->id, 'request_key' => $key, 'amount_minor' => $amount, 'currency' => $campaign->currency,
            'status' => 'initializing', 'created_at' => now(), 'updated_at' => now()]);

        return $this->lock($id);
    }

    public function saveCheckout(string $id, string $reference, string $url): object
    {
        return DB::transaction(function () use ($id, $reference, $url): object {
            $current = $this->lock($id);
            if ($current->checkout_reference !== null && $current->checkout_reference !== $reference) {
                throw new RequestConflictException();
            }
            if ($current->status === 'initializing') {
                DB::table('advertising_checkout_payments')->where('id', $id)->update(['checkout_reference' => $reference,
                    'checkout_url' => $url, 'status' => 'pending', 'updated_at' => now()]);
            }

            return $this->lock($id);
        });
    }

    public function pending(int $limit): array
    {
        return DB::table('advertising_checkout_payments')->where('status', 'pending')->orderBy('updated_at')->limit($limit)->get()->all();
    }

    public function checked(string $id): void
    {
        DB::table('advertising_checkout_payments')->where('id', $id)->where('status', 'pending')->update(['updated_at' => now()]);
    }

    public function complete(string $id, string $payment, callable $post): void
    {
        DB::transaction(function () use ($id, $payment, $post): void {
            $current = $this->lock($id);
            if ($current->status !== 'pending') {
                return;
            }
            $post($current);
            DB::table('advertising_checkout_payments')->where('id', $id)->update(['status' => 'paid',
                'payment_reference' => $payment, 'checkout_url' => null, 'updated_at' => now()]);
        });
    }

    public function expire(string $id): void
    {
        DB::table('advertising_checkout_payments')->where('id', $id)->where('status', 'pending')
            ->update(['status' => 'expired', 'checkout_url' => null, 'updated_at' => now()]);
    }

    public function ownsCheckout(string $reference): bool
    {
        return DB::table('advertising_checkout_payments')->where('checkout_reference', $reference)->exists();
    }

    private function lock(string $id): object
    {
        return DB::table('advertising_checkout_payments')->where('id', $id)->lockForUpdate()->firstOrFail();
    }
}

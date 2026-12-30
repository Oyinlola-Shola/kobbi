<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PaymentStatus;
use App\Enums\PaymentCollectionModel;
use App\Interfaces\PaymentSettlementRepositoryInterface;
use App\Models\MarketplaceOrder;
use App\Models\MarketplacePayment;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentPaymentSettlementRepository implements PaymentSettlementRepositoryInterface
{
    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation);
    }

    public function lockOrder(string $orderId): MarketplaceOrder
    {
        return MarketplaceOrder::query()->whereKey($orderId)->lockForUpdate()->with('items')->firstOrFail();
    }

    public function lockPayment(string $paymentId): MarketplacePayment
    {
        return MarketplacePayment::query()->whereKey($paymentId)->lockForUpdate()->firstOrFail();
    }

    public function lockEvent(string $eventId): ?object
    {
        return DB::table('payment_webhook_events')->where('id', $eventId)->lockForUpdate()->first();
    }

    public function recordEscrow(string $orderId, string $paymentId, string $transactionId, int $lockedMinor, string $currency, bool $feeSettled): void
    {
        DB::table('order_escrows')->insert(['id' => (string) Str::uuid(), 'order_id' => $orderId, 'payment_id' => $paymentId,
            'ledger_transaction_id' => $transactionId, 'locked_minor' => $lockedMinor, 'currency' => $currency,
            'status' => 'held', 'fee_settled_at' => $feeSettled ? now() : null, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function markVerified(MarketplacePayment $payment, string $chargeId): void
    {
        $payment->fill(['charge_reference' => $chargeId, 'status' => PaymentStatus::Verified, 'verified_at' => now()])->save();
    }

    public function hasProviderDispute(string $paymentId): bool
    {
        $payment = MarketplacePayment::query()->whereKey($paymentId)->firstOrFail();
        if ($payment->charge_reference === null) {
            return true;
        }

        return DB::table('payment_webhook_events')
            ->where('type', 'like', 'dispute.%')
            ->where(fn ($query) => $query->whereNull('verified_dispute_status')->orWhere('verified_dispute_status', '<>', 'won'))
            ->where(fn ($query) => $query->where('charge_reference', $payment->charge_reference)
                ->orWhere(function ($unknown) use ($payment): void {
                    $unknown->whereNull('charge_reference');
                    if ($payment->collection_model !== PaymentCollectionModel::PlatformEscrow) {
                        $unknown->where(fn ($account) => $account->where('account_reference', $payment->account_reference)->orWhereNull('account_reference'));
                    }
                }))
            ->exists();
    }

    public function markFailed(MarketplacePayment $payment): void
    {
        $payment->fill(['status' => PaymentStatus::Failed])->save();
    }

    public function markReview(MarketplacePayment $payment): void
    {
        $payment->fill(['status' => PaymentStatus::Review])->save();
    }
}

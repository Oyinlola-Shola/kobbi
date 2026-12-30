<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Constants\PaymentProviderConstants;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Dtos\Payments\VerifiedProviderDispute;
use App\Constants\MaintenanceLimits;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentCollectionModel;
use App\Errors\RequestConflictException;
use App\Interfaces\CheckoutRepositoryInterface;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\OrderRepositoryInterface;
use App\Interfaces\StoreConnectedAccountRepositoryInterface;
use App\Models\MarketplacePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class EloquentMarketplacePaymentRepository implements MarketplacePaymentRepositoryInterface
{
    public function __construct(private CheckoutRepositoryInterface $checkout, private OrderRepositoryInterface $orders,
        private StoreConnectedAccountRepositoryInterface $accounts) {}

    public function claim(User $buyer, string $orderId, string $key): MarketplacePayment
    {
        return DB::transaction(function () use ($buyer, $orderId, $key): MarketplacePayment {
            $this->checkout->lockBuyer($buyer);
            $order = $this->orders->buyerOrder($buyer, $orderId, true);
            $existing = MarketplacePayment::query()->where('buyer_user_id', $buyer->id)->where('idempotency_key', $key)->first();
            if ($existing !== null) {
                if ($existing->order_id !== $orderId) {
                    throw new RequestConflictException();
                }

                return $existing;
            }
            if ($order->status !== OrderStatus::AwaitingPayment || $order->expires_at->isPast()
                || MarketplacePayment::query()->where('order_id', $orderId)->exists()) {
                throw new RequestConflictException();
            }
            if ($order->commission_minor !== 0) {
                throw new RequestConflictException();
            }
            $account = $this->accounts->findForStore($order->store_id)?->provider_account_reference;
            if (! is_string($account) || $account === '') {
                throw new RequestConflictException();
            }

            return MarketplacePayment::query()->create(['order_id' => $orderId, 'buyer_user_id' => $buyer->id,
                'idempotency_key' => $key, 'reference' => 'KOBBI-PAY-'.Str::uuid(), 'account_reference' => $account,
                'status' => PaymentStatus::Initializing, 'collection_model' => PaymentCollectionModel::PlatformEscrow]);
        });
    }

    public function saveInitialization(MarketplacePayment $payment, PaymentInitializationResult $result): MarketplacePayment
    {
        return DB::transaction(function () use ($payment, $result): MarketplacePayment {
            $current = MarketplacePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($current->checkout_reference !== null && $current->checkout_reference !== $result->providerCheckoutReference) {
                throw new RequestConflictException();
            }
            if (in_array($current->status, [PaymentStatus::Initializing, PaymentStatus::Uncertain], true)) {
                $current->fill(['checkout_reference' => $result->providerCheckoutReference, 'redirect_url' => $result->paymentRedirectUrl,
                    'status' => PaymentStatus::Initialized])->save();
            }

            return $current;
        });
    }

    public function markUncertain(MarketplacePayment $payment): void
    {
        MarketplacePayment::query()->whereKey($payment->id)->where('status', PaymentStatus::Initializing->value)
            ->update(['status' => PaymentStatus::Uncertain->value]);
    }

    public function existsForOrder(string $orderId): bool
    {
        return MarketplacePayment::query()->where('order_id', $orderId)->exists();
    }

    public function owned(User $buyer, string $paymentId): MarketplacePayment
    {
        return MarketplacePayment::query()->where('buyer_user_id', $buyer->id)->whereKey($paymentId)->firstOrFail();
    }

    public function receive(ProviderWebhookEvent $event): void
    {
        DB::table('payment_webhook_events')->insertOrIgnore(['id' => (string) Str::uuid(), 'provider_event_id' => $event->providerEventId,
            'type' => $event->eventType, 'account_reference' => $event->providerConnectedAccountReference,
            'dispute_reference' => str_starts_with($event->eventType, 'dispute.')
                ? $this->bounded($event->eventData['dispute_id'] ?? $event->eventData['id'] ?? null) : null,
            'subscription_reference' => str_starts_with($event->eventType, 'customer.subscription.')
                ? $this->bounded($event->eventData['subscription_id'] ?? $event->eventData['id'] ?? null) : null,
            'subscription_event_at' => str_starts_with($event->eventType, 'customer.subscription.') ? $event->occurredAt : null,
            'checkout_reference' => $this->bounded($event->eventData['checkout_id'] ?? null),
            'charge_reference' => $this->bounded(data_get($event->eventData, 'charge_id') ?? data_get($event->eventData, 'charge.id')),
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function pendingEvents(int $limit): array
    {
        return DB::table('payment_webhook_events')->where('status', 'pending')
            ->where(fn ($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('created_at')->limit($limit)->get()->all();
    }

    public function recordVerifiedDispute(string $eventId, VerifiedProviderDispute $dispute): void
    {
        DB::transaction(function () use ($eventId, $dispute): void {
            $event = DB::table('payment_webhook_events')->where('id', $eventId)->lockForUpdate()->first();
            if ($event === null || $event->dispute_reference !== $dispute->id || $dispute->chargeId === null
                || ($event->charge_reference !== null && $event->charge_reference !== $dispute->chargeId)) {
                throw new RequestConflictException();
            }
            DB::table('payment_webhook_events')->where('dispute_reference', $dispute->id)
                ->where(fn ($query) => $query->whereNull('charge_reference')->orWhere('charge_reference', $dispute->chargeId))
                ->where(fn ($query) => $query->whereNull('dispute_updated_at')->orWhere('dispute_updated_at', '<=', $dispute->updatedAt))
                ->update(['charge_reference' => $dispute->chargeId, 'verified_dispute_status' => $dispute->status,
                    'dispute_updated_at' => $dispute->updatedAt]);
            $this->completeEvent($eventId, 'processed');
        });
    }

    public function completeEvent(string $eventId, string $status): void
    {
        DB::table('payment_webhook_events')->where('id', $eventId)->where('status', 'pending')
            ->update(['status' => $status, 'updated_at' => now()]);
    }

    public function retryEvent(string $eventId): void
    {
        DB::table('payment_webhook_events')->where('id', $eventId)->where('status', 'pending')
            ->update(['attempts' => DB::raw('attempts + 1'), 'status' => DB::raw("case when attempts + 1 >= ".MaintenanceLimits::MAXIMUM_PAYMENT_EVENT_ATTEMPTS." then 'review' else 'pending' end"), 'next_attempt_at' => now()->addMinute(), 'updated_at' => now()]);
    }

    public function matchPlatformPayment(string $checkoutReference): ?MarketplacePayment
    {
        return MarketplacePayment::query()->where('collection_model', PaymentCollectionModel::PlatformEscrow->value)
            ->where('checkout_reference', $checkoutReference)->first();
    }

    public function matchPayment(string $account, string $checkoutReference): ?MarketplacePayment
    {
        return MarketplacePayment::query()->where('account_reference', $account)->where('checkout_reference', $checkoutReference)->first();
    }

    private function bounded(mixed $value): ?string
    {
        return is_string($value) && $value !== '' && strlen($value) <= 120 ? $value : null;
    }
}

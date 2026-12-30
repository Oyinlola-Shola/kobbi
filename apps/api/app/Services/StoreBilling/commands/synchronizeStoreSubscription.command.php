<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Apis\Bachs\BachsAmountConverter;
use App\Enums\StoreSubscriptionStatus;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Interfaces\StoreSubscriptionRepositoryInterface;
use Illuminate\Support\Carbon;

final readonly class SynchronizeStoreSubscriptionCommand
{
    public function __construct(private StoreSubscriptionProviderInterface $provider,
        private StoreSubscriptionRepositoryInterface $subscriptions, private BachsAmountConverter $amounts) {}

    public function synchronizeStoreSubscription(string $reference, \DateTimeImmutable $occurredAt): bool
    {
        $record = $this->provider->subscription($reference);
        $id = $record['metadata']['kobbi_subscription_id'] ?? null;
        if (! is_string($id) || ! \Illuminate\Support\Str::isUuid($id)) {
            return false;
        }
        $attempt = $this->subscriptions->find($id);
        if ($attempt === null) {
            return false;
        }
        $customer = $record['customer']['customer_id'] ?? null;
        $email = $record['customer']['email'] ?? null;
        $status = StoreSubscriptionStatus::tryFrom((string) ($record['status'] ?? ''));
        $amount = $this->amounts->convertBachsAmountToMoney($record['amount'] ?? null, $record['currency'] ?? null);
        if (($record['id'] ?? $record['subscription_id'] ?? null) !== $reference
            || ($record['metadata']['kobbi_store_id'] ?? null) !== $attempt->store_id
            || ($record['product_id'] ?? $record['product']['id'] ?? null) !== $attempt->product_reference
            || ! is_string($customer) || ! is_string($email) || strcasecmp($email, $attempt->customer_email) !== 0
            || $amount->currencyCode !== $attempt->currency || $amount->amountInMinorUnits !== (int) $attempt->amount_minor
            || ($record['collection_method'] ?? null) !== 'charge_automatically'
            || ($record['quantity'] ?? null) !== 1 || ($record['billing_cycle']['interval'] ?? null) !== 'month'
            || ($record['billing_cycle']['frequency'] ?? null) !== 1 || $status === null
            || in_array($status, [StoreSubscriptionStatus::Initializing, StoreSubscriptionStatus::Pending], true)) {
            throw new RequestConflictException();
        }
        $end = $record['current_period_end'] ?? null;
        if (! is_string($end)) {
            throw new RequestConflictException();
        }
        $this->subscriptions->synchronize($id, ['id' => $reference, 'customer' => $customer,
            'status' => $status->value, 'periodEnd' => Carbon::parse($end),
            'cancelAtPeriodEnd' => ($record['cancel_at_period_end'] ?? false) === true, 'occurredAt' => $occurredAt]);

        return true;
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\PaymentWebhookEventType;
use App\Constants\PaymentProviderConstants;
use App\Interfaces\PaymentReconciliationRepositoryInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class DatabasePaymentReconciliationRepository implements PaymentReconciliationRepositoryInterface
{
    public function getPendingPaymentEvents(): array
    {
        return DB::table('payment_webhook_inbox')->where('provider', PaymentProviderConstants::BACHS_PROVIDER_NAME)
            ->whereNull('processed_at')->where(fn ($query) => $query->whereNull('retry_after')->orWhere('retry_after', '<=', now()))
            ->where('event_type', PaymentWebhookEventType::CollectionSucceeded->value)->orderBy('created_at')
            ->limit(100)->get()->map(static fn (object $event): array => [
                'id' => $event->id, 'body' => Crypt::decryptString($event->encrypted_payload),
            ])->all();
    }

    public function findPaymentForEvent(string $accountReference, string $checkoutReference, string $paymentReference): ?object
    {
        return DB::table('payment_transactions')->join('store_connected_accounts', 'store_connected_accounts.store_id', '=', 'payment_transactions.store_id')
            ->where('store_connected_accounts.provider_account_reference', $accountReference)
            ->where('payment_transactions.checkout_reference', $checkoutReference)
            ->where('payment_transactions.provider_reference', $paymentReference)
            ->first(['payment_transactions.id', 'payment_transactions.store_id']);
    }

    public function deferPaymentEvent(string $eventId): void
    {
        DB::table('payment_webhook_inbox')->where('id', $eventId)->whereNull('processed_at')
            ->update(['retry_after' => now()->addMinute(), 'attempts' => DB::raw('attempts + 1')]);
    }

    public function markPaymentEventProcessed(string $eventId): void
    {
        DB::table('payment_webhook_inbox')->where('id', $eventId)->whereNull('processed_at')->update(['processed_at' => now()]);
    }
}

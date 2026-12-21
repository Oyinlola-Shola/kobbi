<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Dtos\Payments\ProviderWebhookEvent;
use App\Interfaces\PaymentWebhookRepositoryInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabasePaymentWebhookRepository implements PaymentWebhookRepositoryInterface
{
    public function receivePaymentWebhook(string $provider, ProviderWebhookEvent $event, string $rawBody): void
    {
        DB::table('payment_webhook_inbox')->insertOrIgnore([
            'id' => (string) Str::uuid(), 'provider' => $provider, 'provider_event_id' => $event->providerEventId,
            'event_type' => $event->eventType, 'connected_account_reference' => $event->providerConnectedAccountReference,
            'occurred_at' => $event->occurredAt, 'encrypted_payload' => Crypt::encryptString($rawBody), 'created_at' => now(),
        ]);
    }
}

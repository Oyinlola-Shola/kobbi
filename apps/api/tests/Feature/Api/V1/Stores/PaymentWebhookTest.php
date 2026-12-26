<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Stores;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_webhooks_are_accepted_without_a_user_session(): void
    {
        config(['payments.providers.bachs.webhook_secret' => 'test-secret']);
        $body = json_encode(['id' => 'evt_public', 'type' => 'collection.succeeded',
            'created_at' => now()->toIso8601String(), 'account' => 'acct_store',
            'data' => ['checkout_id' => 'chk_test', 'charge_id' => 'ch_test']], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $headers = ['X-Bachs-Signature-V2' => 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret')];
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $this->transformHeadersToServerVars($headers), $body)->assertAccepted();
        $this->assertDatabaseHas('payment_webhook_events', ['provider_event_id' => 'evt_public', 'status' => 'pending']);
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], [], $body)->assertUnauthorized();
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $this->transformHeadersToServerVars($headers), $body.' ')->assertUnauthorized();
    }
}

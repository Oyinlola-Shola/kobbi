<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_events_are_stored_once_and_invalid_signatures_are_rejected(): void
    {
        config(['payments.providers.bachs.webhook_secret' => 'test-secret']);
        $body = json_encode(['id' => 'evt_test', 'type' => 'collection.succeeded', 'created_at' => now()->toIso8601String(),
            'account' => 'acct_test', 'data' => ['payment_id' => 'pay_test']], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'test-secret');
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_BACHS_TIMESTAMP' => $timestamp, 'HTTP_X_BACHS_SIGNATURE' => $signature];
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], array_merge($headers, ['HTTP_X_BACHS_SIGNATURE' => 'invalid']), $body)
            ->assertUnauthorized();
        $this->assertDatabaseCount('payment_webhook_inbox', 0);
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $headers, $body)->assertNoContent();
        $this->call('POST', '/api/v1/webhooks/payments/bachs', [], [], [], $headers, $body)->assertNoContent();
        $this->assertDatabaseCount('payment_webhook_inbox', 1);
        $this->assertSame($body, Crypt::decryptString(DB::table('payment_webhook_inbox')->value('encrypted_payload')));
    }
}

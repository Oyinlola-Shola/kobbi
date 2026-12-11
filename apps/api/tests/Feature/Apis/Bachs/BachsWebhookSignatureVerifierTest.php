<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Apis\Bachs\BachsWebhookSignatureVerifier;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class BachsWebhookSignatureVerifierTest extends TestCase
{
    private const string WEBHOOK_SECRET = 'whsec_kobbi_test_secret';

    private const string RAW_BODY = '{"id":"evt_1","type":"collection.succeeded","created_at":"2026-12-11T10:00:00Z","data":{}}';

    protected function setUp(): void
    {
        parent::setUp();

        config(['payments.providers.bachs.webhook_secret' => self::WEBHOOK_SECRET]);
        Carbon::setTestNow(Carbon::createFromTimestamp(1_800_000_000));
    }

    public function test_a_valid_version_two_signature_is_accepted(): void
    {
        $headers = ['X-Bachs-Signature-V2' => ['t=1800000000,v1='.$this->sign('1800000000', self::RAW_BODY, self::WEBHOOK_SECRET)]];

        $this->assertTrue($this->verifier()->verifyWebhookSignature(self::RAW_BODY, $headers));
    }

    public function test_any_matching_signature_is_accepted_during_secret_rotation(): void
    {
        $previousSecretSignature = $this->sign('1800000000', self::RAW_BODY, 'whsec_previous_secret');
        $currentSecretSignature = $this->sign('1800000000', self::RAW_BODY, self::WEBHOOK_SECRET);
        $headers = ['x-bachs-signature-v2' => "t=1800000000,v1={$previousSecretSignature},v1={$currentSecretSignature}"];

        $this->assertTrue($this->verifier()->verifyWebhookSignature(self::RAW_BODY, $headers));
    }

    public function test_the_legacy_signature_and_timestamp_headers_are_accepted(): void
    {
        $headers = [
            'X-Bachs-Timestamp' => ['1800000000'],
            'X-Bachs-Signature' => [$this->sign('1800000000', self::RAW_BODY, self::WEBHOOK_SECRET)],
        ];

        $this->assertTrue($this->verifier()->verifyWebhookSignature(self::RAW_BODY, $headers));
    }

    public function test_a_tampered_body_is_rejected(): void
    {
        $headers = ['X-Bachs-Signature-V2' => ['t=1800000000,v1='.$this->sign('1800000000', self::RAW_BODY, self::WEBHOOK_SECRET)]];

        $this->assertFalse($this->verifier()->verifyWebhookSignature(str_replace('evt_1', 'evt_2', self::RAW_BODY), $headers));
    }

    public function test_a_signature_older_than_the_tolerance_is_rejected(): void
    {
        $staleTimestamp = (string) (1_800_000_000 - 301);
        $headers = ['X-Bachs-Signature-V2' => ["t={$staleTimestamp},v1=".$this->sign($staleTimestamp, self::RAW_BODY, self::WEBHOOK_SECRET)]];

        $this->assertFalse($this->verifier()->verifyWebhookSignature(self::RAW_BODY, $headers));
    }

    public function test_missing_headers_or_a_missing_secret_are_rejected(): void
    {
        $validHeaders = ['X-Bachs-Signature-V2' => ['t=1800000000,v1='.$this->sign('1800000000', self::RAW_BODY, self::WEBHOOK_SECRET)]];

        $this->assertFalse($this->verifier()->verifyWebhookSignature(self::RAW_BODY, []));

        config(['payments.providers.bachs.webhook_secret' => null]);

        $this->assertFalse($this->verifier()->verifyWebhookSignature(self::RAW_BODY, $validHeaders));
    }

    private function verifier(): BachsWebhookSignatureVerifier
    {
        return $this->app->make(BachsWebhookSignatureVerifier::class);
    }

    private function sign(string $timestamp, string $rawBody, string $secret): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
    }
}

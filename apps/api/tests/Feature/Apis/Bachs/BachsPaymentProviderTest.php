<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentRefundData;
use App\Exceptions\PaymentProviderNotConfiguredException;
use App\Exceptions\PaymentProviderRequestFailedException;
use App\Interfaces\PaymentProviderInterface;
use App\Types\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsPaymentProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_kobbi_test',
        ]);
        Http::preventStrayRequests();
    }

    public function test_initializing_a_payment_creates_a_platform_owned_checkout_session(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/checkout-sessions' => Http::response([
            'checkout_id' => 'chk_2N3o4P5q6R7s8T9u',
            'checkout_url' => 'https://sandbox-checkout.bachs.io/c/V8xQ2mZpLj9RfTa',
            'status' => 'open',
            'expires_at' => '2026-12-11T11:00:00Z',
        ], 201)]);

        $paymentInitializationResult = $this->paymentProvider()->initializePayment($this->paymentInitializationData());

        $this->assertSame('chk_2N3o4P5q6R7s8T9u', $paymentInitializationResult->providerCheckoutReference);
        $this->assertSame('https://sandbox-checkout.bachs.io/c/V8xQ2mZpLj9RfTa', $paymentInitializationResult->paymentRedirectUrl);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer sk_sandbox_kobbi_test')
            && $request->hasHeader('Idempotency-Key', 'kobbi-payment-KOBBI-PAY-0001')
            && ! $request->hasHeader('X-Account-Id')
            && $request['pricing'] === ['price_type' => 'fixed', 'amount' => '1500.50', 'currency' => 'NGN']
            && $request['reference'] === 'KOBBI-PAY-0001'
            && $request['metadata'] === ['kobbi_order_id' => 'order-1', 'kobbi_store_id' => 'store-1']
            && ! isset($request['transfer_data']));
    }

    public function test_verifying_a_payment_reads_the_charge_from_bachs(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payments/ch_1a2b3c4d5e6f' => Http::response([
            'payment_id' => 'ch_1a2b3c4d5e6f',
            'checkout_id' => 'chk_2N3o4P5q6R7s8T9u',
            'reference' => 'KOBBI-PAY-0001',
            'status' => 'succeeded',
            'amount' => '1500.50',
            'amount_paid' => '1500.50',
            'currency' => 'NGN',
            'completed_at' => '2026-12-11T10:05:00Z',
        ])]);

        $verifiedPaymentTransaction = $this->paymentProvider()->verifyPaymentTransaction('ch_1a2b3c4d5e6f');

        $this->assertTrue($verifiedPaymentTransaction->paymentSucceeded);
        $this->assertSame('KOBBI-PAY-0001', $verifiedPaymentTransaction->kobbiPaymentReference);
        $this->assertTrue($verifiedPaymentTransaction->amountPaid->equals(Money::fromMinorUnits(150_050, 'NGN')));
    }

    public function test_an_underpaid_charge_is_not_treated_as_successful(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payments/*' => Http::response([
            'payment_id' => 'ch_underpaid',
            'status' => 'underpaid',
            'amount' => '1500.50',
            'amount_paid' => '1000.00',
            'currency' => 'NGN',
        ])]);

        $verifiedPaymentTransaction = $this->paymentProvider()->verifyPaymentTransaction('ch_underpaid');

        $this->assertFalse($verifiedPaymentTransaction->paymentSucceeded);
        $this->assertSame(100_000, $verifiedPaymentTransaction->amountPaid->amountInMinorUnits);
    }

    public function test_refunds_send_the_charge_amount_reference_and_idempotency_key(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/refunds' => Http::response(['refund_id' => 'ref_9a8b7c', 'status' => 'processing'], 201)]);

        $paymentRefundResult = $this->paymentProvider()->refundPayment(new PaymentRefundData(
            'KOBBI-REF-0001',
            'ch_1a2b3c4d5e6f',
            Money::fromMinorUnits(50_000, 'NGN'),
            'Seller did not ship the order',
        ));

        $this->assertSame('ref_9a8b7c', $paymentRefundResult->providerRefundReference);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'kobbi-refund-KOBBI-REF-0001')
            && $request['charge_id'] === 'ch_1a2b3c4d5e6f'
            && $request['amount'] === '500.00'
            && $request['reference'] === 'KOBBI-REF-0001');
    }

    public function test_bachs_error_responses_become_typed_provider_failures(): void
    {
        Http::fake(['sandbox-api.bachs.io/*' => Http::response(['detail' => 'Invalid API key', 'error_code' => 'UNAUTHORIZED'], 401)]);

        try {
            $this->paymentProvider()->verifyPaymentTransaction('ch_1a2b3c4d5e6f');
            $this->fail('A Bachs error response was not converted into an exception.');
        } catch (PaymentProviderRequestFailedException $requestFailedException) {
            $this->assertSame('UNAUTHORIZED', $requestFailedException->providerErrorCode);
            $this->assertSame(401, $requestFailedException->providerHttpStatusCode);
            $this->assertFalse($requestFailedException->hasUncertainOutcome());
        }
    }

    public function test_requests_are_refused_without_a_configured_secret_key(): void
    {
        config(['payments.providers.bachs.secret_key' => null]);

        $this->expectException(PaymentProviderNotConfiguredException::class);

        $this->paymentProvider()->initializePayment($this->paymentInitializationData());
    }

    public function test_webhook_envelopes_are_parsed_with_the_connected_account(): void
    {
        $providerWebhookEvent = $this->paymentProvider()->parseWebhookEvent(json_encode([
            'id' => 'evt_3ab4e0d5d27445cf',
            'type' => 'checkout.completed',
            'created_at' => '2026-12-11T10:05:00.123456+00:00',
            'account' => 'acct_3Wq8ZfT1yHnJ5sVe',
            'data' => ['checkout_id' => 'chk_2N3o4P5q6R7s8T9u', 'payment_status' => 'paid'],
        ]));

        $this->assertSame('evt_3ab4e0d5d27445cf', $providerWebhookEvent->providerEventId);
        $this->assertSame('checkout.completed', $providerWebhookEvent->eventType);
        $this->assertSame('acct_3Wq8ZfT1yHnJ5sVe', $providerWebhookEvent->providerConnectedAccountReference);
        $this->assertSame('paid', $providerWebhookEvent->eventData['payment_status']);
    }

    private function paymentProvider(): PaymentProviderInterface
    {
        return $this->app->make(PaymentProviderInterface::class);
    }

    private function paymentInitializationData(): PaymentInitializationData
    {
        return new PaymentInitializationData(
            'KOBBI-PAY-0001',
            'order-1',
            'store-1',
            Money::fromMinorUnits(150_050, 'NGN'),
            'buyer@example.com',
            'Ngozi Okafor',
            'https://kobbi.test/orders/order-1/payment-complete',
            'https://kobbi.test/carts',
        );
    }
}

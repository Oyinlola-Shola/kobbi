<?php

declare(strict_types=1);

namespace Tests\Feature\Apis\Bachs;

use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentRefundData;
use App\Enums\ProcessingFeePayer;
use App\Errors\PaymentProviderNotConfiguredException;
use App\Errors\PaymentProviderRequestFailedException;
use App\Interfaces\PaymentProviderInterface;
use App\Types\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BachsPaymentProviderTest extends TestCase
{
    private const string STORE_ACCOUNT = 'acct_3Wq8ZfT1yHnJ5sVe';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payments.providers.bachs.base_url' => 'https://sandbox-api.bachs.io',
            'payments.providers.bachs.secret_key' => 'sk_sandbox_kobbi_test',
        ]);
        Http::preventStrayRequests();
    }

    public function test_dispute_verification_uses_the_scoped_provider_record(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/disputes/dsp_test' => Http::response([
            'dispute_id' => 'dsp_test', 'charge_id' => 'ch_test', 'status' => 'won',
            'updated_at' => '2026-12-30T10:00:00Z',
        ])]);
        $dispute = $this->paymentProvider()->verifyDispute(self::STORE_ACCOUNT, 'dsp_test');
        $this->assertSame('ch_test', $dispute->chargeId);
        $this->assertSame('won', $dispute->status);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT));
    }

    public function test_initializing_a_payment_creates_a_direct_charge_on_the_store_account_with_kobbi_commission(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/checkout-sessions' => Http::response([
            'checkout_id' => 'chk_2N3o4P5q6R7s8T9u',
            'checkout_url' => 'https://sandbox-checkout.bachs.io/c/V8xQ2mZpLj9RfTa',
            'expires_at' => '2026-12-11T11:00:00Z',
        ], 201)]);

        $paymentInitializationResult = $this->paymentProvider()->initializePayment($this->paymentInitializationData(7_503));

        $this->assertSame('https://sandbox-checkout.bachs.io/c/V8xQ2mZpLj9RfTa', $paymentInitializationResult->paymentRedirectUrl);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request->hasHeader('Idempotency-Key', 'kobbi-payment-KOBBI-PAY-0001')
            && $request['pricing'] === ['price_type' => 'fixed', 'amount' => '1500.50', 'currency' => 'NGN']
            && $request['platform_fee'] === '75.03'
            && $request['customer_bears_fee'] === false
            && $request['reference'] === 'KOBBI-PAY-0001'
            && ! isset($request['transfer_data']));
    }

    public function test_platform_escrow_does_not_charge_the_connected_account_or_split_the_payment(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/checkout-sessions' => Http::response([
            'checkout_id' => 'chk_escrow', 'checkout_url' => 'https://c.example/escrow',
        ], 201)]);
        $data = $this->paymentInitializationData(0);
        $this->paymentProvider()->initializePayment(new PaymentInitializationData(
            $data->kobbiPaymentReference, $data->orderId, $data->storeId, $data->storeConnectedAccountReference,
            $data->amountToCharge, $data->kobbiCommission, $data->buyerEmailAddress, $data->buyerName,
            $data->successUrl, $data->cancelUrl, true,
        ));
        Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('X-Account-Id')
            && ! isset($request['platform_fee']) && ! isset($request['transfer_data'])
            && $request['pricing']['amount'] === '1500.50');
    }

    public function test_a_zero_commission_sends_no_platform_fee(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/checkout-sessions' => Http::response(['checkout_id' => 'chk_1', 'checkout_url' => 'https://c.example/1'], 201)]);

        $this->paymentProvider()->initializePayment($this->paymentInitializationData(0));

        Http::assertSent(fn (Request $request): bool => ! isset($request['platform_fee']));
    }

    public function test_verifying_a_payment_reads_the_store_charge_commission_and_processing_fee(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payments/ch_1a2b3c4d5e6f' => Http::response([
            'payment_id' => 'ch_1a2b3c4d5e6f', 'checkout_id' => 'chk_2N3o4P5q6R7s8T9u', 'reference' => 'KOBBI-PAY-0001',
            'status' => 'succeeded', 'amount' => '1500.50', 'amount_paid' => '1500.50', 'currency' => 'NGN',
            'platform_fee' => '75.03', 'fees' => ['amount' => '22.51', 'currency' => 'NGN'], 'fee_paid_by' => 'platform',
            'completed_at' => '2026-12-11T10:05:00Z',
        ])]);

        $verifiedPaymentTransaction = $this->paymentProvider()->verifyPaymentTransaction(self::STORE_ACCOUNT, 'ch_1a2b3c4d5e6f');

        $this->assertTrue($verifiedPaymentTransaction->paymentSucceeded);
        $this->assertTrue($verifiedPaymentTransaction->isSettled());
        $this->assertSame(ProcessingFeePayer::KobbiPlatform, $verifiedPaymentTransaction->processingFeePaidBy);
        $this->assertSame(2_251, $verifiedPaymentTransaction->providerProcessingFee?->amountInMinorUnits);
        $this->assertSame(7_503, $verifiedPaymentTransaction->kobbiCommission?->amountInMinorUnits);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT));
    }

    public function test_an_accepted_charge_is_not_full_payment(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payments/*' => Http::response([
            'payment_id' => 'ch_pending', 'status' => 'accepted', 'amount' => '1500.50', 'amount_paid' => '1500.50',
            'currency' => 'NGN', 'platform_fee' => null, 'fees' => null, 'fee_paid_by' => null,
        ])]);

        $payment = $this->paymentProvider()->verifyPaymentTransaction(null, 'ch_pending');
        $this->assertFalse($payment->paymentSucceeded);
    }

    public function test_an_unsettled_underpaid_charge_is_neither_successful_nor_settled(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/payments/*' => Http::response([
            'payment_id' => 'ch_underpaid', 'status' => 'underpaid', 'amount' => '1500.50', 'amount_paid' => '1000.00',
            'currency' => 'NGN', 'platform_fee' => null, 'fees' => null, 'fee_paid_by' => null,
        ])]);

        $verifiedPaymentTransaction = $this->paymentProvider()->verifyPaymentTransaction(self::STORE_ACCOUNT, 'ch_underpaid');

        $this->assertFalse($verifiedPaymentTransaction->paymentSucceeded);
        $this->assertFalse($verifiedPaymentTransaction->isSettled());
        $this->assertNull($verifiedPaymentTransaction->providerProcessingFee);
    }

    public function test_refunds_are_issued_as_the_store_account_that_owns_the_charge(): void
    {
        Http::fake(['sandbox-api.bachs.io/v1/refunds' => Http::response(['refund_id' => 'ref_9a8b7c', 'status' => 'processing'], 201)]);

        $paymentRefundResult = $this->paymentProvider()->refundPayment(new PaymentRefundData(
            'KOBBI-REF-0001', self::STORE_ACCOUNT, 'ch_1a2b3c4d5e6f', Money::fromMinorUnits(50_000, 'NGN'), 'Seller did not ship the order',
        ));

        $this->assertSame('ref_9a8b7c', $paymentRefundResult->providerRefundReference);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Account-Id', self::STORE_ACCOUNT)
            && $request->hasHeader('Idempotency-Key', 'kobbi-refund-KOBBI-REF-0001')
            && $request['charge_id'] === 'ch_1a2b3c4d5e6f' && $request['amount'] === '500.00');
    }

    public function test_bachs_error_responses_become_typed_provider_failures(): void
    {
        Http::fake(['sandbox-api.bachs.io/*' => Http::response(['detail' => 'Invalid API key', 'error_code' => 'UNAUTHORIZED'], 401)]);

        try {
            $this->paymentProvider()->verifyPaymentTransaction(self::STORE_ACCOUNT, 'ch_1a2b3c4d5e6f');
            $this->fail('A Bachs error response was not converted into an exception.');
        } catch (PaymentProviderRequestFailedException $requestFailedException) {
            $this->assertSame('UNAUTHORIZED', $requestFailedException->providerErrorCode);
            $this->assertFalse($requestFailedException->hasUncertainOutcome());
        }
    }

    public function test_requests_are_refused_without_a_configured_secret_key(): void
    {
        config(['payments.providers.bachs.secret_key' => null]);

        $this->expectException(PaymentProviderNotConfiguredException::class);

        $this->paymentProvider()->initializePayment($this->paymentInitializationData(0));
    }

    public function test_webhook_envelopes_are_parsed_with_the_originating_store_account(): void
    {
        $providerWebhookEvent = $this->paymentProvider()->parseWebhookEvent(json_encode([
            'id' => 'evt_3ab4e0d5d27445cf', 'type' => 'checkout.completed', 'created_at' => '2026-12-11T10:05:00.123456+00:00',
            'account' => self::STORE_ACCOUNT, 'data' => ['checkout_id' => 'chk_2N3o4P5q6R7s8T9u', 'payment_status' => 'paid'],
        ]));

        $this->assertSame('evt_3ab4e0d5d27445cf', $providerWebhookEvent->providerEventId);
        $this->assertSame(self::STORE_ACCOUNT, $providerWebhookEvent->providerConnectedAccountReference);
        $this->assertSame('paid', $providerWebhookEvent->eventData['payment_status']);
    }

    private function paymentProvider(): PaymentProviderInterface
    {
        return $this->app->make(PaymentProviderInterface::class);
    }

    private function paymentInitializationData(int $commissionInMinorUnits): PaymentInitializationData
    {
        return new PaymentInitializationData(
            'KOBBI-PAY-0001', 'order-1', 'store-1', self::STORE_ACCOUNT,
            Money::fromMinorUnits(150_050, 'NGN'), Money::fromMinorUnits($commissionInMinorUnits, 'NGN'),
            'buyer@example.com', 'Ngozi Okafor',
            'https://kobbi.test/orders/order-1/payment-complete', 'https://kobbi.test/carts',
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\PaymentProviderConstants;
use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\PaymentRefundData;
use App\Dtos\Payments\VerifiedRefund;
use App\Dtos\Payments\VerifiedProviderDispute;
use App\Dtos\Payments\VerifiedCheckoutSession;
use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Interfaces\PaymentProviderInterface;
use App\Enums\CheckoutSessionOutcome;

final readonly class BachsPaymentProvider implements PaymentProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
        private BachsPaymentReader $bachsPaymentReader,
        private BachsWebhookSignatureVerifier $bachsWebhookSignatureVerifier,
        private BachsWebhookEventParser $bachsWebhookEventParser,
    ) {
    }

    public function getPaymentProviderName(): string
    {
        return PaymentProviderConstants::BACHS_PROVIDER_NAME;
    }

    public function initializePayment(PaymentInitializationData $paymentInitializationData): PaymentInitializationResult
    {
        $checkoutSession = $this->bachsApiClient->sendPostRequest(
            '/v1/checkout-sessions',
            $this->buildCheckoutRequestBody($paymentInitializationData),
            'kobbi-payment-'.$paymentInitializationData->kobbiPaymentReference,
            $paymentInitializationData->platformEscrow ? null : $paymentInitializationData->storeConnectedAccountReference,
        );

        return new PaymentInitializationResult(
            $this->bachsResponseReader->readRequiredString($checkoutSession, 'checkout_id'),
            $this->bachsResponseReader->readRequiredString($checkoutSession, 'checkout_url'),
            $this->bachsResponseReader->readOptionalDateTime($checkoutSession, 'expires_at'),
        );
    }

    public function verifyPaymentTransaction(?string $storeConnectedAccountReference, string $providerPaymentReference): VerifiedPaymentTransaction
    {
        $payment = $this->bachsApiClient->sendGetRequest(
            '/v1/payments/'.rawurlencode($providerPaymentReference),
            [],
            $storeConnectedAccountReference,
        );

        return $this->bachsPaymentReader->readVerifiedPaymentTransaction($payment);
    }

    public function verifyDispute(?string $account, string $disputeId): VerifiedProviderDispute
    {
        $dispute = $this->bachsApiClient->sendGetRequest('/v1/disputes/'.rawurlencode($disputeId), [], $account);

        return new VerifiedProviderDispute(
            $this->bachsResponseReader->readRequiredString($dispute, 'dispute_id'),
            $this->bachsResponseReader->readOptionalString($dispute, 'charge_id'),
            $this->bachsResponseReader->readRequiredString($dispute, 'status'),
            $this->bachsResponseReader->readRequiredDateTime($dispute, 'updated_at'),
        );
    }

    public function verifyCheckoutSession(?string $account, string $checkout): VerifiedCheckoutSession
    {
        $session = $this->bachsApiClient->sendGetRequest('/v1/checkout-sessions/'.rawurlencode($checkout), [], $account);

        return new VerifiedCheckoutSession(
            $this->bachsResponseReader->readRequiredString($session, 'checkout_id'),
            $this->bachsResponseReader->readOptionalString($session, 'reference'),
            $this->checkoutOutcome($session),
            $this->bachsAmountConverter->convertBachsAmountToMoney($session['amount'] ?? null, $session['currency'] ?? null),
        );
    }

    private function checkoutOutcome(array $session): CheckoutSessionOutcome
    {
        $chargeStatus = data_get($session, 'charge.status');
        if (! in_array($chargeStatus, ['expired', 'cancelled'], true)
            || ! in_array($session['payment_status'] ?? null, [null, 'failed', 'canceled'], true)) {
            return CheckoutSessionOutcome::Uncertain;
        }

        return match ($session['status'] ?? null) {
            'expired' => CheckoutSessionOutcome::ExpiredUnpaid,
            'cancelled' => CheckoutSessionOutcome::CancelledUnpaid,
            default => CheckoutSessionOutcome::Uncertain,
        };
    }

    public function verifyWebhookSignature(string $rawWebhookRequestBody, array $webhookRequestHeaders): bool
    {
        return $this->bachsWebhookSignatureVerifier->verifyWebhookSignature($rawWebhookRequestBody, $webhookRequestHeaders);
    }

    public function parseWebhookEvent(string $rawWebhookRequestBody): ProviderWebhookEvent
    {
        return $this->bachsWebhookEventParser->parseWebhookEvent($rawWebhookRequestBody);
    }

    public function findRefund(?string $account, string $charge): VerifiedRefund
    {
        $refund = $this->bachsApiClient->sendGetRequest('/v1/refunds/by-charge/'.rawurlencode($charge), [], $account);
        $currency = $refund['currency'] ?? null;
        $money = fn ($amount) => $amount === null ? null : $this->bachsAmountConverter->convertBachsAmountToMoney($amount, $currency);

        return new VerifiedRefund($this->bachsResponseReader->readRequiredString($refund, 'refund_id'),
            $this->bachsResponseReader->readRequiredString($refund, 'charge_id'),
            $this->bachsResponseReader->readRequiredString($refund, 'reference'),
            $this->bachsResponseReader->readRequiredString($refund, 'status'), $money($refund['requested_amount'] ?? null),
            $money($refund['refunded_amount'] ?? null), $money($refund['refund_fee_amount'] ?? null), $refund['fee_bearer'] ?? null);
    }

    public function refundPayment(PaymentRefundData $paymentRefundData): PaymentRefundResult
    {
        $idempotencyKey = 'kobbi-refund-'.$paymentRefundData->kobbiRefundReference;

        $refund = $this->bachsApiClient->sendPostRequest('/v1/refunds', [
            'charge_id' => $paymentRefundData->providerPaymentReference,
            'reference' => $paymentRefundData->kobbiRefundReference,
            'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($paymentRefundData->amountToRefund),
            'reason' => $paymentRefundData->refundReason,
            'fee_bearer' => 'org',
            'idempotency_key' => $idempotencyKey,
        ], $idempotencyKey, $paymentRefundData->storeConnectedAccountReference);

        return new PaymentRefundResult(
            $this->bachsResponseReader->readRequiredString($refund, 'refund_id'),
            $this->bachsResponseReader->readRequiredString($refund, 'status'),
        );
    }

    private function buildCheckoutRequestBody(PaymentInitializationData $paymentInitializationData): array
    {
        $checkoutRequestBody = [
            'pricing' => [
                'price_type' => 'fixed',
                'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($paymentInitializationData->amountToCharge),
                'currency' => $paymentInitializationData->amountToCharge->currencyCode,
            ],
            'customer' => array_filter([
                'email' => $paymentInitializationData->buyerEmailAddress,
                'name' => $paymentInitializationData->buyerName,
            ], static fn (?string $customerValue): bool => $customerValue !== null && $customerValue !== ''),
            'customer_bears_fee' => false,
            'reference' => $paymentInitializationData->kobbiPaymentReference,
            'metadata' => [
                'kobbi_order_id' => $paymentInitializationData->orderId,
                'kobbi_store_id' => $paymentInitializationData->storeId,
            ],
            'success_url' => $paymentInitializationData->successUrl,
            'cancel_url' => $paymentInitializationData->cancelUrl,
            'customer_creation' => 'if_required',
        ];

        if (! $paymentInitializationData->platformEscrow && $paymentInitializationData->kobbiCommission->amountInMinorUnits > 0) {
            $checkoutRequestBody['platform_fee'] = $this->bachsAmountConverter->convertMoneyToBachsAmount(
                $paymentInitializationData->kobbiCommission,
            );
        }

        return $checkoutRequestBody;
    }
}

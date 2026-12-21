<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\PaymentProviderConstants;
use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\PaymentRefundData;
use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Interfaces\PaymentProviderInterface;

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
            $this->buildDirectChargeCheckoutRequestBody($paymentInitializationData),
            'kobbi-payment-'.$paymentInitializationData->kobbiPaymentReference,
            $paymentInitializationData->storeConnectedAccountReference,
        );

        return new PaymentInitializationResult(
            $this->bachsResponseReader->readRequiredString($checkoutSession, 'checkout_id'),
            $this->bachsResponseReader->readRequiredString($checkoutSession, 'checkout_url'),
            $this->bachsResponseReader->readOptionalDateTime($checkoutSession, 'expires_at'),
        );
    }

    public function verifyPaymentTransaction(string $storeConnectedAccountReference, string $providerPaymentReference): VerifiedPaymentTransaction
    {
        $payment = $this->bachsApiClient->sendGetRequest(
            '/v1/payments/'.rawurlencode($providerPaymentReference),
            [],
            $storeConnectedAccountReference,
        );

        return $this->bachsPaymentReader->readVerifiedPaymentTransaction($payment);
    }

    public function verifyWebhookSignature(string $rawWebhookRequestBody, array $webhookRequestHeaders): bool
    {
        return $this->bachsWebhookSignatureVerifier->verifyWebhookSignature($rawWebhookRequestBody, $webhookRequestHeaders);
    }

    public function parseWebhookEvent(string $rawWebhookRequestBody): ProviderWebhookEvent
    {
        return $this->bachsWebhookEventParser->parseWebhookEvent($rawWebhookRequestBody);
    }

    public function findPaymentRefund(PaymentRefundData $data): ?PaymentRefundResult
    {
        try {
            $refund = $this->bachsApiClient->sendGetRequest('/v1/refunds/by-charge/'.rawurlencode($data->providerPaymentReference),
                [], $data->storeConnectedAccountReference);
        } catch (\App\Errors\PaymentProviderRequestFailedException $exception) {
            if ($exception->providerHttpStatusCode === 404) {
                return null;
            }

            throw $exception;
        }

        return $this->verifyRefund($refund, $data);
    }

    public function getPaymentRefund(PaymentRefundData $data, string $reference): PaymentRefundResult
    {
        $refund = $this->bachsApiClient->sendGetRequest('/v1/refunds/'.rawurlencode($reference), [], $data->storeConnectedAccountReference);

        return $this->verifyRefund($refund, $data, $reference);
    }

    public function refundPayment(PaymentRefundData $paymentRefundData): PaymentRefundResult
    {
        $idempotencyKey = 'kobbi-refund-'.$paymentRefundData->kobbiRefundReference;

        $refund = $this->bachsApiClient->sendPostRequest('/v1/refunds', [
            'charge_id' => $paymentRefundData->providerPaymentReference,
            'reference' => $paymentRefundData->kobbiRefundReference,
            'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($paymentRefundData->amountToRefund),
            'reason' => $paymentRefundData->refundReason,
            'idempotency_key' => $idempotencyKey,
        ], $idempotencyKey, $paymentRefundData->storeConnectedAccountReference);

        return $this->verifyRefund($refund, $paymentRefundData);
    }

    private function verifyRefund(array $refund, PaymentRefundData $data, ?string $reference = null): PaymentRefundResult
    {
        $id = $this->bachsResponseReader->readRequiredString($refund, 'refund_id');
        $status = $this->bachsResponseReader->readRequiredString($refund, 'status');
        $requested = $this->bachsAmountConverter->convertBachsAmountToMoney($refund['requested_amount'] ?? null, $refund['currency'] ?? null);
        if (($reference !== null && $reference !== $id) || ($refund['charge_id'] ?? null) !== $data->providerPaymentReference
            || ($refund['reference'] ?? null) !== $data->kobbiRefundReference || ! $requested->equals($data->amountToRefund)) {
            throw new \App\Errors\PaymentProviderResponseInvalidException(\App\Constants\PaymentProviderConstants::BACHS_PROVIDER_NAME, 'Refund mismatch');
        }
        if ($status === 'success') {
            $returned = $this->bachsAmountConverter->convertBachsAmountToMoney($refund['refunded_amount'] ?? null, $refund['currency'] ?? null);
            $fee = $this->bachsAmountConverter->convertBachsAmountToMoney($refund['refund_fee_amount'] ?? null, $refund['currency'] ?? null);
            if (! $returned->equals($data->amountToRefund) || $fee->amountInMinorUnits !== 0) {
                throw new \App\Errors\PaymentProviderResponseInvalidException(\App\Constants\PaymentProviderConstants::BACHS_PROVIDER_NAME, 'Refund amount mismatch');
            }
        }

        return new PaymentRefundResult($id, $status);
    }

    private function buildDirectChargeCheckoutRequestBody(PaymentInitializationData $paymentInitializationData): array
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

        if ($paymentInitializationData->kobbiCommission->amountInMinorUnits > 0) {
            $checkoutRequestBody['platform_fee'] = $this->bachsAmountConverter->convertMoneyToBachsAmount(
                $paymentInitializationData->kobbiCommission,
            );
        }

        return $checkoutRequestBody;
    }
}

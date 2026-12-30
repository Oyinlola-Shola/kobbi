<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\PaymentRefundData;
use App\Dtos\Payments\VerifiedRefund;
use App\Dtos\Payments\VerifiedProviderDispute;
use App\Dtos\Payments\VerifiedCheckoutSession;
use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Dtos\Payments\VerifiedPaymentTransaction;

interface PaymentProviderInterface
{
    public function getPaymentProviderName(): string;

    public function initializePayment(PaymentInitializationData $paymentInitializationData): PaymentInitializationResult;

    public function verifyPaymentTransaction(?string $storeConnectedAccountReference, string $providerPaymentReference): VerifiedPaymentTransaction;

    public function verifyDispute(?string $account, string $disputeId): VerifiedProviderDispute;

    public function verifyCheckoutSession(?string $account, string $checkout): VerifiedCheckoutSession;

    public function verifyWebhookSignature(string $rawWebhookRequestBody, array $webhookRequestHeaders): bool;

    public function parseWebhookEvent(string $rawWebhookRequestBody): ProviderWebhookEvent;

    public function findRefund(?string $account, string $charge): VerifiedRefund;

    public function refundPayment(PaymentRefundData $paymentRefundData): PaymentRefundResult;
}

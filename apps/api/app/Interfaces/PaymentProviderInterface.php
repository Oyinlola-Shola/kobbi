<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\PaymentRefundData;
use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;

interface PaymentProviderInterface
{
    public function getPaymentProviderName(): string;

    public function initializePayment(PaymentInitializationData $paymentInitializationData): PaymentInitializationResult;

    public function verifyPaymentTransaction(string $providerPaymentReference): VerifiedPaymentTransaction;

    public function verifyWebhookSignature(string $rawWebhookRequestBody, array $webhookRequestHeaders): bool;

    public function refundPayment(PaymentRefundData $paymentRefundData): PaymentRefundResult;
}

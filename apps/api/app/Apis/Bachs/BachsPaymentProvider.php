<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\Payments\PaymentInitializationData;
use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\PaymentRefundData;
use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Exceptions\PaymentProviderNotConfiguredException;
use App\Interfaces\PaymentProviderInterface;

final class BachsPaymentProvider implements PaymentProviderInterface
{
    private const string PAYMENT_PROVIDER_NAME = 'bachs';

    public function getPaymentProviderName(): string
    {
        return self::PAYMENT_PROVIDER_NAME;
    }

    public function initializePayment(PaymentInitializationData $paymentInitializationData): PaymentInitializationResult
    {
        throw new PaymentProviderNotConfiguredException(self::PAYMENT_PROVIDER_NAME, 'payment initialization');
    }

    public function verifyPaymentTransaction(string $providerPaymentReference): VerifiedPaymentTransaction
    {
        throw new PaymentProviderNotConfiguredException(self::PAYMENT_PROVIDER_NAME, 'transaction verification');
    }

    public function verifyWebhookSignature(string $rawWebhookRequestBody, array $webhookRequestHeaders): bool
    {
        return false;
    }

    public function refundPayment(PaymentRefundData $paymentRefundData): PaymentRefundResult
    {
        throw new PaymentProviderNotConfiguredException(self::PAYMENT_PROVIDER_NAME, 'refunds');
    }
}

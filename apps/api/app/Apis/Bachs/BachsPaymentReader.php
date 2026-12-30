<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\BachsProtocolConstants;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\ProcessingFeePayer;
use App\Types\Money;

final readonly class BachsPaymentReader
{
    public function __construct(
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function readVerifiedPaymentTransaction(array $payment): VerifiedPaymentTransaction
    {
        $paymentStatus = $this->bachsResponseReader->readRequiredString($payment, 'status');
        $paymentCurrency = $payment['currency'] ?? null;

        return new VerifiedPaymentTransaction(
            $this->bachsResponseReader->readRequiredString($payment, 'payment_id'),
            $this->bachsResponseReader->readOptionalString($payment, 'checkout_id'),
            $this->bachsResponseReader->readOptionalString($payment, 'reference'),
            $paymentStatus,
            in_array($paymentStatus, BachsProtocolConstants::SUCCESSFUL_PAYMENT_STATUSES, true),
            $this->bachsAmountConverter->convertBachsAmountToMoney($payment['amount'] ?? null, $paymentCurrency),
            $this->bachsAmountConverter->convertBachsAmountToMoney($payment['amount_paid'] ?? null, $paymentCurrency),
            $this->readOptionalAmount($payment['platform_fee'] ?? null, $paymentCurrency),
            $this->readProcessingFee($payment['fees'] ?? null),
            ProcessingFeePayer::tryFrom((string) ($payment['fee_paid_by'] ?? '')),
            $this->bachsResponseReader->readOptionalDateTime($payment, 'completed_at'),
            $this->bachsResponseReader->readOptionalString($payment, 'subscription_id'),
        );
    }

    private function readProcessingFee(mixed $processingFee): ?Money
    {
        if (! is_array($processingFee)) {
            return null;
        }

        return $this->readOptionalAmount($processingFee['amount'] ?? null, $processingFee['currency'] ?? null);
    }

    private function readOptionalAmount(mixed $bachsAmount, mixed $currencyCode): ?Money
    {
        return $bachsAmount === null ? null : $this->bachsAmountConverter->convertBachsAmountToMoney($bachsAmount, $currencyCode);
    }
}

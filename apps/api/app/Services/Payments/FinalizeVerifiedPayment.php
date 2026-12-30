<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Enums\ProcessingFeePayer;
use App\Models\MarketplaceOrder;
use App\Models\MarketplacePayment;

final class FinalizeVerifiedPayment
{
    public function matches(MarketplaceOrder $order, MarketplacePayment $payment, VerifiedPaymentTransaction $verified): bool
    {
        $expectedCommission = $order->commission_minor;

        return $verified->paymentSucceeded && $verified->providerPaymentStatus === 'succeeded' && $verified->kobbiPaymentReference === $payment->reference
            && $verified->providerCheckoutReference === $payment->checkout_reference
            && $verified->amountCharged->currencyCode === $order->currency
            && $verified->amountCharged->amountInMinorUnits === $order->total_minor
            && $verified->amountPaid->equals($verified->amountCharged)
            && (($expectedCommission === 0 && $verified->kobbiCommission === null)
                || ($verified->kobbiCommission?->currencyCode === $order->currency
                    && $verified->kobbiCommission?->amountInMinorUnits === $expectedCommission));
    }

    public function merchantFee(MarketplaceOrder $order, VerifiedPaymentTransaction $verified): ?int
    {
        if ($verified->processingFeePaidBy !== ProcessingFeePayer::StoreConnectedAccount || $verified->providerProcessingFee === null) {
            return null;
        }
        $fee = $verified->providerProcessingFee;
        if ($fee->currencyCode !== $order->currency || $fee->amountInMinorUnits < 0
            || $fee->amountInMinorUnits > $order->total_minor - $order->commission_minor) {
            return null;
        }

        return $fee->amountInMinorUnits;
    }
}

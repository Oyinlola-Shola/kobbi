<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Configs\PaymentConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Dtos\Payments\PaymentInitializationData;
use App\Errors\PaymentUnavailableException;
use App\Interfaces\ConnectedAccountProviderInterface;
use App\Interfaces\PaymentInitializationRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Types\Money;
use App\Utils\ConnectedAccountSafety;

final readonly class InitializePaymentCommand
{
    public function __construct(
        private PaymentInitializationRepositoryInterface $payments,
        private PaymentProviderInterface $provider,
        private ConnectedAccountProviderInterface $accounts,
        private PaymentConfiguration $configuration,
    ) {
    }

    public function initializePayment(string $userId, string $orderId): array
    {
        $order = $this->payments->getPayableOrder($userId, $orderId);
        $successUrl = $this->configuration->getPaymentReturnUrl('success');
        $cancelUrl = $this->configuration->getPaymentReturnUrl('cancel');
        $basisPoints = $this->configuration->getCommissionBasisPoints();
        $reference = $order->provider_account_reference;
        $account = $this->accounts->getStoreAccountStatus($reference);
        $schedule = $this->accounts->getStorePayoutSchedule($reference);
        if (! ConnectedAccountSafety::hasRequiredControls($account, $reference)
            || data_get($schedule, 'schedule_by_currency.'.$order->currency.'.interval') !== 'manual'
            || $order->currency !== BachsProtocolConstants::STORE_CURRENCY) {
            throw new PaymentUnavailableException;
        }
        foreach (BachsProtocolConstants::SELLING_CAPABILITIES as $capability) {
            if (data_get($account, 'capabilities.'.$capability.'.status') !== 'active') {
                throw new PaymentUnavailableException;
            }
        }

        $payment = $this->payments->claimPayment($userId, $orderId, $basisPoints);
        if ($payment->checkout_reference === null) {
            $result = $this->provider->initializePayment(new PaymentInitializationData(
                $payment->provider_reference, $orderId, $order->store_id, $reference,
                Money::fromMinorUnits((int) $payment->amount_minor, $payment->currency),
                Money::fromMinorUnits((int) $payment->commission_minor, $payment->currency),
                $order->email, $order->name, $successUrl, $cancelUrl,
            ));
            $this->payments->recordCheckout($payment->id, $result);
        }

        return $this->payments->getPaymentCheckout($userId, $payment->id);
    }
}

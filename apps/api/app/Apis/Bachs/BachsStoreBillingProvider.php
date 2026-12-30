<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Interfaces\StoreBillingProviderInterface;
use App\Types\Money;

final readonly class BachsStoreBillingProvider implements StoreBillingProviderInterface
{
    public function __construct(private BachsApiClient $client, private BachsAmountConverter $amounts,
        private BachsResponseReader $reader, private BachsPaymentReader $payments) {}

    public function initializePlatformPayment(string $reference, Money $amount, string $email, string $success, string $cancel): PaymentInitializationResult
    {
        $session = $this->client->sendPostRequest('/v1/checkout-sessions', [
            'pricing' => ['price_type' => 'fixed', 'amount' => $this->amounts->convertMoneyToBachsAmount($amount), 'currency' => $amount->currencyCode],
            'customer' => ['email' => $email], 'customer_bears_fee' => false, 'reference' => $reference,
            'success_url' => $success, 'cancel_url' => $cancel,
        ], 'kobbi-store-opening-'.$reference);

        return new PaymentInitializationResult($this->reader->readRequiredString($session, 'checkout_id'),
            $this->reader->readRequiredString($session, 'checkout_url'), $this->reader->readOptionalDateTime($session, 'expires_at'));
    }

    public function verifyPlatformPayment(string $checkout, string $reference, Money $amount): ?VerifiedPaymentTransaction
    {
        $session = $this->client->sendGetRequest('/v1/checkout-sessions/'.rawurlencode($checkout));
        if (($session['checkout_id'] ?? null) !== $checkout || ($session['reference'] ?? null) !== $reference
            || ($session['status'] ?? null) !== 'completed' || ($session['payment_status'] ?? null) !== 'succeeded') {
            return null;
        }
        $charge = $session['charge']['id'] ?? null;
        if (! is_string($charge) || $charge === '') {
            return null;
        }
        $payment = $this->payments->readVerifiedPaymentTransaction($this->client->sendGetRequest('/v1/payments/'.rawurlencode($charge)));

        return $payment->paymentSucceeded && $payment->providerPaymentReference === $charge
            && $payment->providerCheckoutReference === $checkout && $payment->kobbiPaymentReference === $reference
            && $payment->amountCharged->equals($amount) && $payment->amountPaid->equals($amount) ? $payment : null;
    }
}

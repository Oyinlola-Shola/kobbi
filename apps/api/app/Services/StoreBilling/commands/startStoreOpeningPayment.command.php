<?php

declare(strict_types=1);

namespace App\Services\StoreBilling\Commands;

use App\Configs\PaymentRedirectConfiguration;
use App\Configs\StoreBillingConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Errors\RequestConflictException;
use App\Interfaces\StoreBillingProviderInterface;
use App\Interfaces\StoreOpeningPaymentRepositoryInterface;
use App\Models\User;
use App\Types\Money;
use Illuminate\Support\Carbon;

final readonly class StartStoreOpeningPaymentCommand
{
    public function __construct(private StoreOpeningPaymentRepositoryInterface $payments,
        private StoreBillingProviderInterface $provider, private StoreBillingConfiguration $configuration,
        private PaymentRedirectConfiguration $redirects) {}

    public function startStoreOpeningPayment(User $owner, string $storeId): object
    {
        $amount = $this->configuration->openingFeeMinor();
        if ($amount <= 0) {
            $this->payments->owned($owner, $storeId);
            throw new RequestConflictException();
        }
        $payment = $this->payments->claim($owner, $storeId, $amount);
        if ($payment->status !== 'initializing') {
            return $payment;
        }
        if (Carbon::parse($payment->created_at)->addHours(BachsProtocolConstants::IDEMPOTENCY_WINDOW_HOURS)->isPast()) {
            throw new RequestConflictException();
        }
        $result = $this->provider->initializePlatformPayment($payment->id,
            Money::fromMinorUnits((int) $payment->amount_minor, $payment->currency), $owner->email,
            $this->redirects->url('success'), $this->redirects->url('cancel'));
        $url = $result->paymentRedirectUrl;
        if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
            throw new PaymentProviderResponseInvalidException('bachs', 'invalid checkout redirect URL');
        }

        return $this->payments->saveCheckout($payment->id, $result->providerCheckoutReference, $url);
    }
}

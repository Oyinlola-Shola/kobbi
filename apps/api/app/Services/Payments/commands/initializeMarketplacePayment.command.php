<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Configs\PaymentRedirectConfiguration;
use App\Constants\BachsProtocolConstants;
use App\Dtos\Payments\PaymentInitializationData;
use App\Enums\PaymentStatus;
use App\Enums\PaymentCollectionModel;
use App\Errors\PaymentProviderRequestFailedException;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Errors\RequestConflictException;
use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\StoreSellingEligibilityInterface;
use App\Models\MarketplacePayment;
use App\Models\User;
use App\Services\Orders\Queries\GetBuyerOrderQuery;
use App\Types\Money;

final readonly class InitializeMarketplacePaymentCommand
{
    public function __construct(private MarketplacePaymentRepositoryInterface $payments, private PaymentProviderInterface $provider,
        private GetBuyerOrderQuery $orders, private StoreSellingEligibilityInterface $eligibility, private PaymentRedirectConfiguration $redirects) {}

    public function initializeMarketplacePayment(User $buyer, string $orderId, string $key): MarketplacePayment
    {
        $payment = $this->payments->claim($buyer, $orderId, hash('sha256', $key));
        if ($payment->status === PaymentStatus::Initialized || $payment->status === PaymentStatus::Verified) {
            return $payment;
        }
        if (! in_array($payment->status, [PaymentStatus::Initializing, PaymentStatus::Uncertain], true)
            || $payment->created_at->addHours(BachsProtocolConstants::IDEMPOTENCY_WINDOW_HOURS)->isPast()) {
            throw new RequestConflictException();
        }
        $order = $this->orders->getBuyerOrder($buyer, $orderId);
        if (! $this->eligibility->canSell($order->store_id)) {
            throw new RequestConflictException();
        }
        $data = new PaymentInitializationData($payment->reference, $order->id, $order->store_id, $payment->account_reference,
            Money::fromMinorUnits($order->total_minor, $order->currency), Money::fromMinorUnits($order->commission_minor, $order->currency),
            $buyer->email, $buyer->name, $this->redirects->url('success'), $this->redirects->url('cancel'),
            $payment->collection_model === PaymentCollectionModel::PlatformEscrow);
        try {
            $result = $this->provider->initializePayment($data);
        } catch (PaymentProviderRequestFailedException $exception) {
            $this->payments->markUncertain($payment);

            throw $exception;
        }

        $url = $result->paymentRedirectUrl;
        if (filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
            $this->payments->markUncertain($payment);

            throw new PaymentProviderResponseInvalidException('bachs', 'invalid checkout redirect URL');
        }

        return $this->payments->saveInitialization($payment, $result);
    }
}

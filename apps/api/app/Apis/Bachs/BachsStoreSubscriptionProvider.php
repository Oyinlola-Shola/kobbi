<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\Payments\PaymentInitializationResult;
use App\Interfaces\StoreSubscriptionProviderInterface;
use App\Types\Money;

final readonly class BachsStoreSubscriptionProvider implements StoreSubscriptionProviderInterface
{
    public function __construct(private BachsApiClient $client, private BachsResponseReader $reader, private BachsAmountConverter $amounts) {}

    public function verifyProduct(string $product, int $amount): bool
    {
        $record = $this->client->sendGetRequest('/v1/products/'.rawurlencode($product));
        $price = $record['price'] ?? [];

        return ($record['id'] ?? null) === $product && ($record['status'] ?? null) === 'active'
            && ($record['billing_cycle']['interval'] ?? null) === 'month'
            && ($record['billing_cycle']['frequency'] ?? null) === 1
            && ($record['trial_period'] ?? null) === null && ($price['price_type'] ?? null) === 'fixed'
            && ($price['currency'] ?? null) === 'USD' && is_string($price['amount'] ?? null)
            && $this->amounts->convertBachsAmountToMoney($price['amount'], 'USD')->equals(Money::fromMinorUnits($amount, 'USD'));
    }

    public function initialize(string $attempt, string $store, string $product, string $email, string $success, string $cancel): PaymentInitializationResult
    {
        $session = $this->client->sendPostRequest('/v1/checkout-sessions', [
            'product_cart' => [['product_id' => $product, 'quantity' => 1]],
            'customer' => ['email' => $email], 'billing_currency' => 'USD',
            'metadata' => ['kobbi_subscription_id' => $attempt, 'kobbi_store_id' => $store],
            'success_url' => $success, 'cancel_url' => $cancel,
        ], 'kobbi-store-subscription-'.$attempt);

        return new PaymentInitializationResult($this->reader->readRequiredString($session, 'checkout_id'),
            $this->reader->readRequiredString($session, 'checkout_url'), $this->reader->readOptionalDateTime($session, 'expires_at'));
    }

    public function checkout(string $reference): array
    {
        return $this->client->sendGetRequest('/v1/checkout-sessions/'.rawurlencode($reference));
    }

    public function subscription(string $reference): array
    {
        return $this->client->sendGetRequest('/v1/subscriptions/'.rawurlencode($reference));
    }

    public function portal(string $customer, string $requestKey): string
    {
        $session = $this->client->sendPostRequest('/v1/customers/'.rawurlencode($customer).'/portal-sessions', [],
            'kobbi-store-portal-'.$requestKey);

        return $this->reader->readRequiredString($session, 'url');
    }
}

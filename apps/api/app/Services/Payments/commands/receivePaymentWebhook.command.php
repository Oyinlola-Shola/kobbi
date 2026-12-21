<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Errors\InvalidPaymentWebhookSignatureException;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\PaymentWebhookRepositoryInterface;

final readonly class ReceivePaymentWebhookCommand
{
    public function __construct(private PaymentProviderInterface $provider, private PaymentWebhookRepositoryInterface $webhooks)
    {
    }

    public function receivePaymentWebhook(string $rawBody, array $headers): void
    {
        if (! $this->provider->verifyWebhookSignature($rawBody, $headers)) {
            throw new InvalidPaymentWebhookSignatureException;
        }

        $event = $this->provider->parseWebhookEvent($rawBody);
        $this->webhooks->receivePaymentWebhook($this->provider->getPaymentProviderName(), $event, $rawBody);
    }
}

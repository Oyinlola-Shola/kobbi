<?php

declare(strict_types=1);

namespace App\Services\Payments\Commands;

use App\Interfaces\MarketplacePaymentRepositoryInterface;
use App\Interfaces\PaymentProviderInterface;
use Illuminate\Auth\AuthenticationException;

final readonly class ReceivePaymentWebhookCommand
{
    public function __construct(private PaymentProviderInterface $provider, private MarketplacePaymentRepositoryInterface $payments) {}

    public function receivePaymentWebhook(string $body, array $headers): void
    {
        if (! $this->provider->verifyWebhookSignature($body, $headers)) {
            throw new AuthenticationException();
        }

        $this->payments->receive($this->provider->parseWebhookEvent($body));
    }
}

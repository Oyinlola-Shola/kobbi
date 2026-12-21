<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\ProviderWebhookEvent;

interface PaymentWebhookRepositoryInterface
{
    public function receivePaymentWebhook(string $provider, ProviderWebhookEvent $event, string $rawBody): void;
}

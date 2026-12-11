<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;

final readonly class PaymentConfiguration
{
    public function __construct(private ConfigurationRepository $configurationRepository)
    {
    }

    public function getDefaultPaymentProviderName(): string
    {
        return (string) $this->configurationRepository->get('payments.default_provider');
    }

    public function getDefaultCurrencyCode(): string
    {
        return (string) $this->configurationRepository->get('payments.default_currency');
    }

    public function getBachsWebhookSecret(): ?string
    {
        $webhookSecret = $this->configurationRepository->get('payments.providers.bachs.webhook_secret');

        return is_string($webhookSecret) && $webhookSecret !== '' ? $webhookSecret : null;
    }

    public function isBachsCredentialConfigurationPresent(): bool
    {
        $bachsConfiguration = (array) $this->configurationRepository->get('payments.providers.bachs');

        return ! empty($bachsConfiguration['base_url'])
            && ! empty($bachsConfiguration['secret_key'])
            && ! empty($bachsConfiguration['webhook_secret']);
    }
}

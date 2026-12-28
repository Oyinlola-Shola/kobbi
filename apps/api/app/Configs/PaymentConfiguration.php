<?php

declare(strict_types=1);

namespace App\Configs;

use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderNotConfiguredException;
use Illuminate\Contracts\Config\Repository as ConfigurationRepository;

final readonly class PaymentConfiguration
{
    public function __construct(private ConfigurationRepository $configurationRepository)
    {
    }

    public function getBachsApiBaseUrl(): string
    {
        return rtrim((string) $this->configurationRepository->get('payments.providers.bachs.base_url'), '/');
    }

    public function getBachsPlatformAccountReference(): ?string
    {
        return $this->getNonEmptyStringOrNull('payments.providers.bachs.platform_account_reference');
    }

    public function getBachsSecretKey(): ?string
    {
        return $this->getNonEmptyStringOrNull('payments.providers.bachs.secret_key');
    }

    public function getBachsWebhookSecret(): ?string
    {
        return $this->getNonEmptyStringOrNull('payments.providers.bachs.webhook_secret');
    }

    public function getBachsRequestTimeoutSeconds(): int
    {
        return (int) $this->configurationRepository->get('payments.providers.bachs.request_timeout_seconds');
    }

    public function getBachsWebhookSignatureToleranceSeconds(): int
    {
        return (int) $this->configurationRepository->get('payments.providers.bachs.webhook_signature_tolerance_seconds');
    }

    public function getBachsOnboardingUrl(string $kind): string
    {
        $url = $this->getNonEmptyStringOrNull('payments.providers.bachs.onboarding_'.$kind.'_url');

        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new PaymentProviderNotConfiguredException(
                PaymentProviderConstants::BACHS_PROVIDER_NAME,
                'BACHS_ONBOARDING_'.strtoupper($kind).'_URL',
            );
        }

        return $url;
    }

    private function getNonEmptyStringOrNull(string $configurationKey): ?string
    {
        $configuredValue = $this->configurationRepository->get($configurationKey);

        return is_string($configuredValue) && $configuredValue !== '' ? $configuredValue : null;
    }
}

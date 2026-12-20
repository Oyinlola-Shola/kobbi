<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository as ConfigurationRepository;

final readonly class MediaStorageConfiguration
{
    public function __construct(private ConfigurationRepository $configurationRepository)
    {
    }

    public function getPublicMediaDiskName(): string
    {
        return (string) $this->configurationRepository->get('kobbi.media.public_disk');
    }

    public function getPrivateMediaDiskName(): string
    {
        return (string) $this->configurationRepository->get('kobbi.media.private_disk');
    }

    public function getSignedUrlLifetimeMinutes(): int
    {
        return (int) $this->configurationRepository->get('kobbi.media.signed_url_lifetime_minutes');
    }

    public function getUploadGatewayUrl(): string
    {
        return rtrim((string) $this->configurationRepository->get('kobbi.media.upload_gateway_url'), '/');
    }

    public function getUploadGrantSecret(): string
    {
        return (string) $this->configurationRepository->get('kobbi.media.upload_grant_secret');
    }
}

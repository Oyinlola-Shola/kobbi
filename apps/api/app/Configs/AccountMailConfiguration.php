<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class AccountMailConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function verificationUrl(): ?string
    {
        $url = $this->configuration->get('account_mail.verification_url');

        return is_string($url) ? $url : null;
    }

    public function passwordResetUrl(): ?string
    {
        $url = $this->configuration->get('account_mail.password_reset_url');

        return is_string($url) ? $url : null;
    }

    public function verificationExpiryMinutes(): int
    {
        return (int) $this->configuration->get('account_mail.verification_expiry_minutes');
    }

    public function passwordResetExpiryMinutes(): int
    {
        return (int) $this->configuration->get('account_mail.password_reset_expiry_minutes');
    }
}

<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class AuthenticationConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function turnstileSecret(): ?string
    {
        $secret = $this->configuration->get('services.turnstile.secret_key');

        return is_string($secret) && $secret !== '' ? $secret : null;
    }

    public function sessionLifetimeMinutes(): int
    {
        return (int) $this->configuration->get('session.lifetime');
    }
}

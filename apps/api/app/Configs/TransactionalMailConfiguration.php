<?php

declare(strict_types=1);

namespace App\Configs;

use Illuminate\Contracts\Config\Repository;

final readonly class TransactionalMailConfiguration
{
    public function __construct(private Repository $configuration) {}

    public function defaultMailer(): string
    {
        return (string) $this->configuration->get('mail.default');
    }

    public function transport(string $mailer): ?string
    {
        $transport = $this->configuration->get("mail.mailers.{$mailer}.transport");

        return is_string($transport) ? $transport : null;
    }

    public function isTestingEnvironment(): bool
    {
        return $this->configuration->get('app.env') === 'testing';
    }
}

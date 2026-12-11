<?php

declare(strict_types=1);

namespace App\Dtos\ConnectedAccounts;

use DateTimeImmutable;

final readonly class ConnectedAccountOnboardingLink
{
    public function __construct(
        public string $onboardingUrl,
        public ?DateTimeImmutable $expiresAt,
    ) {
    }
}

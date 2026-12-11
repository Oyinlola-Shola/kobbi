<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use DateTimeImmutable;

final readonly class ProviderWebhookEvent
{
    public function __construct(
        public string $providerEventId,
        public string $eventType,
        public DateTimeImmutable $occurredAt,
        public ?string $providerConnectedAccountReference,
        public array $eventData,
    ) {
    }
}

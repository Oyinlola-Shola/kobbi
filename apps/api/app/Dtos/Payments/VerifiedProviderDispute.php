<?php

declare(strict_types=1);

namespace App\Dtos\Payments;

use DateTimeImmutable;

final readonly class VerifiedProviderDispute
{
    public function __construct(public string $id, public ?string $chargeId, public string $status, public DateTimeImmutable $updatedAt) {}
}

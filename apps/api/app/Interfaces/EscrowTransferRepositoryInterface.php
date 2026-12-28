<?php

declare(strict_types=1);

namespace App\Interfaces;

interface EscrowTransferRepositoryInterface
{
    public function isPlatformEscrow(string $paymentId): bool;

    public function transfer(string $escrowId): ?object;

    public function create(string $escrowId): object;

    public function update(string $id, string $status, ?string $providerReference = null): void;
}

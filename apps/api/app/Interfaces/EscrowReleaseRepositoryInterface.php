<?php

declare(strict_types=1);

namespace App\Interfaces;

interface EscrowReleaseRepositoryInterface
{
    public function getEscrowReleaseCandidates(?string $afterId): array;

    public function releaseEscrowFundsAfterBuyerConfirmsReceipt(string $storeId, string $orderId, int $minimumHoldHours): array;
}

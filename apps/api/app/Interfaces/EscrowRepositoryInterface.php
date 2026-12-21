<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\VerifiedPaymentTransaction;

interface EscrowRepositoryInterface
{
    public function getPendingFeeRecoveries(?string $afterId): array;

    public function claimEscrowFeeRecovery(string $storeId, string $escrowId, \App\Types\Money $fee): ?array;

    public function recordEscrowFeeRecovery(string $storeId, string $escrowId, \App\Types\Money $fee, string $reference, bool $paid): void;

    public function holdOrderProceedsInEscrow(string $storeId, string $paymentId, VerifiedPaymentTransaction $verified): array;
}

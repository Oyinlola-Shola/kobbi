<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\FeeRecoveryStatus;
use Closure;

interface PaymentFeeRecoveryRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function candidates(int $limit): array;

    public function lockEscrow(string $paymentId): ?object;

    public function recovery(string $paymentId): ?object;

    public function createRecovery(string $paymentId, string $reference, int $amount, string $currency, string $transactionId): object;

    public function updateRecovery(string $id, FeeRecoveryStatus $status, ?string $providerId = null, ?string $transactionId = null): void;

    public function settleEscrow(string $id, int $remaining): void;
}

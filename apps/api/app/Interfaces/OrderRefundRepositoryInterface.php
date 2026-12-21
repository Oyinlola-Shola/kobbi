<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payments\PaymentRefundResult;
use App\Dtos\FundsTransfers\CompletedFundsTransfer;

interface OrderRefundRepositoryInterface
{
    public function getBuyerOrderRefunds(string $userId, string $orderId): array;

    public function getStoreOrderRefunds(string $storeId, string $orderId): array;

    public function requestDisputeRefund(string $disputeId, string $actorId, string $reason): array;

    public function getPendingOrderRefunds(?string $afterId): array;

    public function withOrderRefundLock(string $id, callable $operation): void;

    public function recordRefundTransfer(string $id, CompletedFundsTransfer $transfer): void;

    public function recordOrderRefund(string $id, PaymentRefundResult $refund): void;
}

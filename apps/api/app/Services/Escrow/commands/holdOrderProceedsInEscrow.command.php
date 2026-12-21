<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Dtos\Payments\VerifiedPaymentTransaction;
use App\Interfaces\EscrowRepositoryInterface;

final readonly class HoldOrderProceedsInEscrowCommand
{
    public function __construct(private EscrowRepositoryInterface $escrow)
    {
    }

    public function holdOrderProceedsInEscrow(string $storeId, string $paymentId, VerifiedPaymentTransaction $verified): array
    {
        return $this->escrow->holdOrderProceedsInEscrow($storeId, $paymentId, $verified);
    }
}

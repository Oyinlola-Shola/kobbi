<?php

declare(strict_types=1);

namespace App\Services\Escrow\Commands;

use App\Configs\EscrowConfiguration;
use App\Interfaces\EscrowReleaseRepositoryInterface;

final readonly class ReleaseEscrowFundsAfterBuyerConfirmsReceiptCommand
{
    public function __construct(private EscrowReleaseRepositoryInterface $escrow, private EscrowConfiguration $configuration)
    {
    }

    public function releaseEscrowFundsAfterBuyerConfirmsReceipt(string $storeId, string $orderId): array
    {
        return $this->escrow->releaseEscrowFundsAfterBuyerConfirmsReceipt(
            $storeId, $orderId, max(0, $this->configuration->getMinimumHoldHoursAfterDelivery()),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Services\OrderReceipts\Commands;

use App\Configs\EscrowConfiguration;
use App\Interfaces\OrderReceiptRepositoryInterface;

final readonly class AutomaticallyConfirmOrderReceiptsCommand
{
    public function __construct(private OrderReceiptRepositoryInterface $receipts, private EscrowConfiguration $configuration) {}

    public function automaticallyConfirmOrderReceipts(): int
    {
        if (! $this->configuration->isAutomaticReceiptConfirmationEnabled()) {
            return 0;
        }

        return $this->receipts->automaticallyConfirmOrderReceipts($this->configuration->getAutomaticReceiptConfirmationDaysAfterDelivery());
    }
}

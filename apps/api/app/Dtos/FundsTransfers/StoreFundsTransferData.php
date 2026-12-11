<?php

declare(strict_types=1);

namespace App\Dtos\FundsTransfers;

use App\Types\Money;

final readonly class StoreFundsTransferData
{
    public function __construct(
        public string $kobbiTransferReference,
        public string $storeConnectedAccountReference,
        public Money $amountToTransfer,
        public string $transferGroup,
        public string $transferDescription,
    ) {
    }
}

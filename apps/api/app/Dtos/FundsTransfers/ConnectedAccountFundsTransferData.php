<?php

declare(strict_types=1);

namespace App\Dtos\FundsTransfers;

use App\Types\Money;

final readonly class ConnectedAccountFundsTransferData
{
    public function __construct(
        public string $kobbiTransferReference,
        public string $providerConnectedAccountReference,
        public Money $amountToTransfer,
        public string $transferGroup,
        public string $transferDescription,
    ) {
    }
}

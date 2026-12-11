<?php

declare(strict_types=1);

namespace App\Dtos\FundsTransfers;

final readonly class CompletedFundsTransfer
{
    public function __construct(
        public string $providerTransferReference,
        public string $providerTransferStatus,
    ) {
    }
}

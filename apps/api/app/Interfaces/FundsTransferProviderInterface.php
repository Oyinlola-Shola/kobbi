<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\FundsTransfers\VerifiedFundsTransfer;
use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\StoreFundsTransferData;

interface FundsTransferProviderInterface
{
    public function findTransferForAccount(string $storeAccount, string $reference): ?VerifiedFundsTransfer;

    public function recoverFundsFromStoreToPlatform(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer;

    public function sendFundsFromPlatformToStore(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer;
}

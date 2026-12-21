<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\StoreFundsTransferData;

interface FundsTransferProviderInterface
{
    public function getStoreToPlatformTransfer(StoreFundsTransferData $data, string $reference): CompletedFundsTransfer;

    public function recoverFundsFromStoreToPlatform(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer;

    public function getPlatformToStoreTransfer(StoreFundsTransferData $data, string $reference): CompletedFundsTransfer;

    public function sendFundsFromPlatformToStore(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer;
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\ConnectedAccountFundsTransferData;

interface FundsTransferProviderInterface
{
    public function transferFundsToConnectedAccount(ConnectedAccountFundsTransferData $connectedAccountFundsTransferData): CompletedFundsTransfer;
}

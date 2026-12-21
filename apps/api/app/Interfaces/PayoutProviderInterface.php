<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\Payouts\CreatedPayout;

interface PayoutProviderInterface
{
    public function getConnectedAccountPayoutDestination(string $accountReference, string $destinationReference): array;

    public function findConnectedAccountPayout(ConnectedAccountPayoutData $data): ?CreatedPayout;

    public function createConnectedAccountPayout(ConnectedAccountPayoutData $connectedAccountPayoutData): CreatedPayout;
}

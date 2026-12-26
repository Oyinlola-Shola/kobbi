<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\Payouts\CreatedPayout;
use App\Dtos\Payouts\PayoutDestination;
use App\Dtos\Payouts\VerifiedPayout;

interface PayoutProviderInterface
{
    public function destination(string $account, string $destination): PayoutDestination;

    public function findPayout(string $account, string $reference): ?VerifiedPayout;

    public function createConnectedAccountPayout(ConnectedAccountPayoutData $connectedAccountPayoutData): CreatedPayout;
}

<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\Payouts\CreatedPayout;
use App\Interfaces\PayoutProviderInterface;

final readonly class BachsPayoutProvider implements PayoutProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function createConnectedAccountPayout(ConnectedAccountPayoutData $connectedAccountPayoutData): CreatedPayout
    {
        $payout = $this->bachsApiClient->sendPostRequest('/v1/payouts', [
            'destination' => $connectedAccountPayoutData->providerPayoutDestinationReference,
            'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($connectedAccountPayoutData->amountToPayOut),
            'reference' => $connectedAccountPayoutData->kobbiPayoutReference,
            'narration' => $connectedAccountPayoutData->payoutNarration,
        ], 'kobbi-payout-'.$connectedAccountPayoutData->kobbiPayoutReference, $connectedAccountPayoutData->providerConnectedAccountReference);

        return new CreatedPayout(
            $this->bachsResponseReader->readRequiredString($payout, 'id'),
            $this->bachsResponseReader->readRequiredString($payout, 'status'),
        );
    }
}

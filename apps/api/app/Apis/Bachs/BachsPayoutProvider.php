<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\Payouts\CreatedPayout;
use App\Interfaces\PayoutProviderInterface;
use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Types\Money;

final readonly class BachsPayoutProvider implements PayoutProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function getConnectedAccountPayoutDestination(string $accountReference, string $destinationReference): array
    {
        return $this->bachsApiClient->sendGetRequest(
            '/v1/payouts/destinations/'.rawurlencode($destinationReference), [], $accountReference,
        );
    }

    public function findConnectedAccountPayout(ConnectedAccountPayoutData $data): ?CreatedPayout
    {
        $response = $this->bachsApiClient->sendGetRequest('/v1/payouts', ['reference' => $data->kobbiPayoutReference],
            $data->storeConnectedAccountReference);
        if (! isset($response['items'], $response['total']) || ! is_array($response['items']) || (int) $response['total'] > 1) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'Invalid payout list');
        }

        return $response['items'] === [] ? null : $this->verifyPayout($response['items'][0], $data);
    }

    public function createConnectedAccountPayout(ConnectedAccountPayoutData $connectedAccountPayoutData): CreatedPayout
    {
        $payout = $this->bachsApiClient->sendPostRequest('/v1/payouts', [
            'destination' => $connectedAccountPayoutData->providerPayoutDestinationReference,
            'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($connectedAccountPayoutData->amountToPayOut),
            'reference' => $connectedAccountPayoutData->kobbiPayoutReference,
            'narration' => $connectedAccountPayoutData->payoutNarration,
        ], 'kobbi-payout-'.$connectedAccountPayoutData->kobbiPayoutReference, $connectedAccountPayoutData->storeConnectedAccountReference);

        return $this->verifyPayout($payout, $connectedAccountPayoutData);
    }

    private function verifyPayout(array $payout, ConnectedAccountPayoutData $data): CreatedPayout
    {
        $amount = $this->bachsAmountConverter->convertBachsAmountToMoney($payout['amount'] ?? null, $payout['currency'] ?? null);
        $fee = $this->bachsAmountConverter->convertBachsAmountToMoney($payout['fee'] ?? null, $payout['source_currency'] ?? null);
        $total = $this->bachsAmountConverter->convertBachsAmountToMoney($payout['total_debited'] ?? null, $payout['source_currency'] ?? null);
        if (! $amount->equals($data->amountToPayOut) || $fee->currencyCode !== $amount->currencyCode
            || $fee->isNegative() || ! $amount->add($fee)->equals($total)
            || ($payout['destination'] ?? null) !== $data->providerPayoutDestinationReference
            || ($payout['reference'] ?? null) !== $data->kobbiPayoutReference) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'Payout does not match withdrawal');
        }

        return new CreatedPayout($this->bachsResponseReader->readRequiredString($payout, 'id'),
            $this->bachsResponseReader->readRequiredString($payout, 'status'), $fee);
    }
}

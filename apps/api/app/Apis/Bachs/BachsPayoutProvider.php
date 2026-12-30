<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\Payouts\ConnectedAccountPayoutData;
use App\Dtos\Payouts\CreatedPayout;
use App\Dtos\Payouts\PayoutDestination;
use App\Dtos\Payouts\VerifiedPayout;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Interfaces\PayoutProviderInterface;

final readonly class BachsPayoutProvider implements PayoutProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function destination(string $account, string $destination): PayoutDestination
    {
        $data = $this->bachsApiClient->sendGetRequest('/v1/payouts/destinations/'.rawurlencode($destination), [], $account);
        if (($data['id'] ?? null) !== $destination || ! is_bool($data['is_usable'] ?? null)) {
            throw new PaymentProviderResponseInvalidException('bachs', 'invalid payout destination');
        }

        return new PayoutDestination($destination, $this->bachsResponseReader->readRequiredString($data, 'currency'), $data['is_usable']);
    }

    public function findPayout(string $account, string $reference): ?VerifiedPayout
    {
        $response = $this->bachsApiClient->sendGetRequest('/v1/payouts', ['reference' => $reference], $account);
        $items = $response['items'] ?? null;
        if (! is_array($items) || count($items) > 1) {
            throw new PaymentProviderResponseInvalidException('bachs', 'invalid payout lookup');
        }
        if ($items === []) {
            return null;
        }
        $id = $this->bachsResponseReader->readRequiredString($items[0], 'id');
        $data = $this->bachsApiClient->sendGetRequest('/v1/payouts/'.rawurlencode($id), [], $account);
        $currency = $data['currency'] ?? null;
        $source = $data['source_currency'] ?? $currency;
        if ($source !== $currency || ($data['id'] ?? null) !== $id) {
            throw new PaymentProviderResponseInvalidException('bachs', 'invalid payout currency or identity');
        }

        return new VerifiedPayout($id, $data['reference'] ?? null, $data['destination'] ?? null,
            $this->bachsResponseReader->readRequiredString($data, 'status'),
            $this->bachsAmountConverter->convertBachsAmountToMoney($data['amount'] ?? null, $currency),
            isset($data['fee']) ? $this->bachsAmountConverter->convertBachsAmountToMoney($data['fee'], $source) : null,
            isset($data['total_debited']) ? $this->bachsAmountConverter->convertBachsAmountToMoney($data['total_debited'], $source) : null);
    }

    public function createConnectedAccountPayout(ConnectedAccountPayoutData $connectedAccountPayoutData): CreatedPayout
    {
        $payout = $this->bachsApiClient->sendPostRequest('/v1/payouts', [
            'destination' => $connectedAccountPayoutData->providerPayoutDestinationReference,
            'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($connectedAccountPayoutData->amountToPayOut),
            'reference' => $connectedAccountPayoutData->kobbiPayoutReference,
            'narration' => $connectedAccountPayoutData->payoutNarration,
        ], 'kobbi-payout-'.$connectedAccountPayoutData->kobbiPayoutReference, $connectedAccountPayoutData->storeConnectedAccountReference);

        return new CreatedPayout(
            $this->bachsResponseReader->readRequiredString($payout, 'id'),
            $this->bachsResponseReader->readRequiredString($payout, 'status'),
        );
    }
}

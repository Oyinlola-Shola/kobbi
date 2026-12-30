<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaymentProviderConstants;
use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\VerifiedFundsTransfer;
use App\Errors\PaymentProviderResponseInvalidException;
use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Errors\PaymentProviderFundsNotYetSettledException;
use App\Errors\PaymentProviderRequestFailedException;
use App\Interfaces\FundsTransferProviderInterface;

final readonly class BachsFundsTransferProvider implements FundsTransferProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function findTransferForAccount(string $storeAccount, string $reference): ?VerifiedFundsTransfer
    {
        $offset = 0;
        do {
            $page = $this->bachsApiClient->sendGetRequest('/v1/transfers', [
                'connected_account_id' => $storeAccount, 'kind' => 'manual', 'limit' => 100, 'offset' => $offset,
            ]);
            $items = $page['items'] ?? null;
            if (! is_array($items)) {
                throw new PaymentProviderResponseInvalidException('bachs', 'invalid transfer list');
            }
            foreach ($items as $item) {
                if (data_get($item, 'metadata.kobbi_transfer_reference') === $reference) {
                    $id = $this->bachsResponseReader->readRequiredString($item, 'id');
                    $data = $this->bachsApiClient->sendGetRequest('/v1/transfers/'.rawurlencode($id));
                    if (($data['id'] ?? null) !== $id || data_get($data, 'metadata.kobbi_transfer_reference') !== $reference) {
                        throw new PaymentProviderResponseInvalidException('bachs', 'invalid transfer identity');
                    }

                    return new VerifiedFundsTransfer($id, $this->bachsResponseReader->readRequiredString($data, 'source'),
                        $this->bachsResponseReader->readRequiredString($data, 'destination'), $reference,
                        $this->bachsResponseReader->readRequiredString($data, 'status'),
                        $this->bachsAmountConverter->convertBachsAmountToMoney($data['amount'] ?? null, $data['currency'] ?? null));
                }
            }
            $offset += count($items);
        } while (count($items) === 100 && $offset < (int) data_get($page, 'pagination.total', 0) && $offset < 10000);

        return null;
    }

    public function recoverFundsFromStoreToPlatform(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer
    {
        return $this->sendTransfer(
            $storeFundsTransferData,
            BachsProtocolConstants::TRANSFER_TO_ACTING_ACCOUNT_PARENT,
            $storeFundsTransferData->storeConnectedAccountReference,
        );
    }

    public function sendFundsFromPlatformToStore(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer
    {
        return $this->sendTransfer($storeFundsTransferData, $storeFundsTransferData->storeConnectedAccountReference, null);
    }

    private function sendTransfer(
        StoreFundsTransferData $storeFundsTransferData,
        string $transferDestination,
        ?string $actingConnectedAccountReference,
    ): CompletedFundsTransfer {
        try {
            $transfer = $this->bachsApiClient->sendPostRequest('/v1/transfers', [
                'destination' => $transferDestination,
                'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($storeFundsTransferData->amountToTransfer),
                'currency' => $storeFundsTransferData->amountToTransfer->currencyCode,
                'transfer_group' => $storeFundsTransferData->transferGroup,
                'description' => $storeFundsTransferData->transferDescription,
                'metadata' => ['kobbi_transfer_reference' => $storeFundsTransferData->kobbiTransferReference],
            ], 'kobbi-transfer-'.$storeFundsTransferData->kobbiTransferReference, $actingConnectedAccountReference);
        } catch (PaymentProviderRequestFailedException $requestFailedException) {
            if ($requestFailedException->providerErrorCode === BachsProtocolConstants::INSUFFICIENT_BALANCE_ERROR_CODE) {
                throw new PaymentProviderFundsNotYetSettledException(PaymentProviderConstants::BACHS_PROVIDER_NAME);
            }

            throw $requestFailedException;
        }

        return new CompletedFundsTransfer(
            $this->bachsResponseReader->readRequiredString($transfer, 'id'),
            $this->bachsResponseReader->readRequiredString($transfer, 'status'),
        );
    }
}

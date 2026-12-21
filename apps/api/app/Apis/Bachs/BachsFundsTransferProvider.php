<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\BachsProtocolConstants;
use App\Constants\PaymentProviderConstants;
use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\StoreFundsTransferData;
use App\Errors\PaymentProviderFundsNotYetSettledException;
use App\Errors\PaymentProviderRequestFailedException;
use App\Interfaces\FundsTransferProviderInterface;
use App\Errors\PaymentProviderResponseInvalidException;

final readonly class BachsFundsTransferProvider implements FundsTransferProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function getStoreToPlatformTransfer(StoreFundsTransferData $data, string $reference): CompletedFundsTransfer
    {
        $transfer = $this->bachsApiClient->sendGetRequest('/v1/transfers/'.rawurlencode($reference), [], $data->storeConnectedAccountReference);

        return $this->verifyRecoveryTransfer($transfer, $data, $reference);
    }

    public function recoverFundsFromStoreToPlatform(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer
    {
        $transfer = $this->sendTransfer(
            $storeFundsTransferData,
            BachsProtocolConstants::TRANSFER_TO_ACTING_ACCOUNT_PARENT,
            $storeFundsTransferData->storeConnectedAccountReference,
        );

        return $transfer;
    }

    public function getPlatformToStoreTransfer(StoreFundsTransferData $data, string $reference): CompletedFundsTransfer
    {
        $transfer = $this->bachsApiClient->sendGetRequest('/v1/transfers/'.rawurlencode($reference));

        return $this->verifyPlatformTransfer($transfer, $data, $reference);
    }

    public function sendFundsFromPlatformToStore(StoreFundsTransferData $storeFundsTransferData): CompletedFundsTransfer
    {
        $transfer = $this->sendTransfer($storeFundsTransferData, $storeFundsTransferData->storeConnectedAccountReference, null);

        return $transfer;
    }

    private function verifyPlatformTransfer(array $transfer, StoreFundsTransferData $data, ?string $reference = null): CompletedFundsTransfer
    {
        $id = $this->bachsResponseReader->readRequiredString($transfer, 'id');
        $amount = $this->bachsAmountConverter->convertBachsAmountToMoney($transfer['amount'] ?? null, $transfer['currency'] ?? null);
        if (($reference !== null && $reference !== $id) || ! $amount->equals($data->amountToTransfer)
            || ($transfer['destination'] ?? null) !== $data->storeConnectedAccountReference
            || ($transfer['transfer_group'] ?? null) !== $data->transferGroup
            || ($transfer['metadata']['kobbi_transfer_reference'] ?? null) !== $data->kobbiTransferReference) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'Transfer does not match commission return');
        }

        return new CompletedFundsTransfer($id, $this->bachsResponseReader->readRequiredString($transfer, 'status'));
    }

    private function verifyRecoveryTransfer(array $transfer, StoreFundsTransferData $data, ?string $reference = null): CompletedFundsTransfer
    {
        $id = $this->bachsResponseReader->readRequiredString($transfer, 'id');
        $amount = $this->bachsAmountConverter->convertBachsAmountToMoney($transfer['amount'] ?? null, $transfer['currency'] ?? null);
        if (($reference !== null && $reference !== $id) || ! $amount->equals($data->amountToTransfer)
            || ($transfer['source'] ?? null) !== $data->storeConnectedAccountReference
            || ($transfer['transfer_group'] ?? null) !== $data->transferGroup
            || ($transfer['metadata']['kobbi_transfer_reference'] ?? null) !== $data->kobbiTransferReference
            || ! is_string($transfer['destination'] ?? null) || $transfer['destination'] === $data->storeConnectedAccountReference) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'Transfer does not match recovery');
        }

        return new CompletedFundsTransfer($id, $this->bachsResponseReader->readRequiredString($transfer, 'status'));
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

        if ($actingConnectedAccountReference !== null) {
            return $this->verifyRecoveryTransfer($transfer, $storeFundsTransferData);
        }

        return $this->verifyPlatformTransfer($transfer, $storeFundsTransferData);
    }
}

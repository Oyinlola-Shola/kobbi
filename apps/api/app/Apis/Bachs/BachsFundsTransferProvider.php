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

final readonly class BachsFundsTransferProvider implements FundsTransferProviderInterface
{
    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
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

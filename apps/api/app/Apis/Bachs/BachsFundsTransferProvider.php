<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Dtos\FundsTransfers\CompletedFundsTransfer;
use App\Dtos\FundsTransfers\ConnectedAccountFundsTransferData;
use App\Exceptions\PaymentProviderFundsNotYetSettledException;
use App\Exceptions\PaymentProviderRequestFailedException;
use App\Interfaces\FundsTransferProviderInterface;

final readonly class BachsFundsTransferProvider implements FundsTransferProviderInterface
{
    private const string INSUFFICIENT_BALANCE_ERROR_CODE = 'INSUFFICIENT_BALANCE';

    public function __construct(
        private BachsApiClient $bachsApiClient,
        private BachsAmountConverter $bachsAmountConverter,
        private BachsResponseReader $bachsResponseReader,
    ) {
    }

    public function transferFundsToConnectedAccount(ConnectedAccountFundsTransferData $connectedAccountFundsTransferData): CompletedFundsTransfer
    {
        try {
            $transfer = $this->bachsApiClient->sendPostRequest('/v1/transfers', [
                'destination' => $connectedAccountFundsTransferData->providerConnectedAccountReference,
                'amount' => $this->bachsAmountConverter->convertMoneyToBachsAmount($connectedAccountFundsTransferData->amountToTransfer),
                'currency' => $connectedAccountFundsTransferData->amountToTransfer->currencyCode,
                'transfer_group' => $connectedAccountFundsTransferData->transferGroup,
                'description' => $connectedAccountFundsTransferData->transferDescription,
                'metadata' => ['kobbi_transfer_reference' => $connectedAccountFundsTransferData->kobbiTransferReference],
            ], 'kobbi-transfer-'.$connectedAccountFundsTransferData->kobbiTransferReference);
        } catch (PaymentProviderRequestFailedException $requestFailedException) {
            if ($requestFailedException->providerErrorCode === self::INSUFFICIENT_BALANCE_ERROR_CODE) {
                throw new PaymentProviderFundsNotYetSettledException(BachsApiClient::PAYMENT_PROVIDER_NAME);
            }

            throw $requestFailedException;
        }

        return new CompletedFundsTransfer(
            $this->bachsResponseReader->readRequiredString($transfer, 'id'),
            $this->bachsResponseReader->readRequiredString($transfer, 'status'),
        );
    }
}

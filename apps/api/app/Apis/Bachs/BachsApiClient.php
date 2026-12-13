<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Configs\PaymentConfiguration;
use App\Constants\PaymentProviderConstants;
use App\Errors\PaymentProviderNotConfiguredException;
use App\Errors\PaymentProviderRequestFailedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

final readonly class BachsApiClient
{
    public function __construct(
        private HttpClientFactory $httpClientFactory,
        private PaymentConfiguration $paymentConfiguration,
    ) {
    }

    public function sendPostRequest(
        string $apiPath,
        array $requestBody,
        string $idempotencyKey,
        ?string $actingConnectedAccountReference = null,
    ): array {
        $pendingRequest = $this->buildAuthenticatedRequest($actingConnectedAccountReference)
            ->withHeaders(['Idempotency-Key' => $idempotencyKey]);

        return $this->readSuccessfulResponse(fn (): Response => $pendingRequest->post($apiPath, $requestBody));
    }

    public function sendGetRequest(
        string $apiPath,
        array $queryParameters = [],
        ?string $actingConnectedAccountReference = null,
    ): array {
        $pendingRequest = $this->buildAuthenticatedRequest($actingConnectedAccountReference);

        return $this->readSuccessfulResponse(fn (): Response => $pendingRequest->get($apiPath, $queryParameters));
    }

    private function buildAuthenticatedRequest(?string $actingConnectedAccountReference): PendingRequest
    {
        $secretKey = $this->paymentConfiguration->getBachsSecretKey();

        if ($secretKey === null) {
            throw new PaymentProviderNotConfiguredException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'BACHS_SECRET_KEY');
        }

        $pendingRequest = $this->httpClientFactory
            ->baseUrl($this->paymentConfiguration->getBachsApiBaseUrl())
            ->withToken($secretKey)
            ->acceptJson()
            ->asJson()
            ->timeout($this->paymentConfiguration->getBachsRequestTimeoutSeconds());

        if ($actingConnectedAccountReference !== null) {
            $pendingRequest->withHeaders(['X-Account-Id' => $actingConnectedAccountReference]);
        }

        return $pendingRequest;
    }

    private function readSuccessfulResponse(callable $sendRequest): array
    {
        try {
            $response = $sendRequest();
        } catch (ConnectionException $connectionException) {
            throw new PaymentProviderRequestFailedException(
                PaymentProviderConstants::BACHS_PROVIDER_NAME,
                PaymentProviderConstants::CONNECTION_FAILED_ERROR_CODE,
                null,
                $connectionException->getMessage(),
            );
        }

        if ($response->successful()) {
            return (array) $response->json();
        }

        throw new PaymentProviderRequestFailedException(
            PaymentProviderConstants::BACHS_PROVIDER_NAME,
            (string) ($response->json('error_code') ?? 'HTTP_'.$response->status()),
            $response->status(),
            (string) ($response->json('detail') ?? 'No error detail was returned.'),
        );
    }
}

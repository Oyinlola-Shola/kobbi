<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Constants\PaymentProviderConstants;
use App\Dtos\Payments\ProviderWebhookEvent;
use App\Errors\PaymentProviderResponseInvalidException;
use JsonException;

final readonly class BachsWebhookEventParser
{
    public function __construct(private BachsResponseReader $bachsResponseReader)
    {
    }

    public function parseWebhookEvent(string $rawWebhookRequestBody): ProviderWebhookEvent
    {
        try {
            $webhookEnvelope = json_decode($rawWebhookRequestBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'webhook body is not valid JSON');
        }

        if (! is_array($webhookEnvelope) || ! is_array($webhookEnvelope['data'] ?? null)) {
            throw new PaymentProviderResponseInvalidException(PaymentProviderConstants::BACHS_PROVIDER_NAME, 'webhook data is missing');
        }

        return new ProviderWebhookEvent(
            $this->bachsResponseReader->readRequiredString($webhookEnvelope, 'id'),
            $this->bachsResponseReader->readRequiredString($webhookEnvelope, 'type'),
            $this->bachsResponseReader->readRequiredDateTime($webhookEnvelope, 'created_at'),
            $this->bachsResponseReader->readOptionalString($webhookEnvelope, 'account'),
            $webhookEnvelope['data'],
        );
    }
}

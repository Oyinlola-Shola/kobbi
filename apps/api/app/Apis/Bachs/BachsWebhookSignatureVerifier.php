<?php

declare(strict_types=1);

namespace App\Apis\Bachs;

use App\Configs\PaymentConfiguration;
use Illuminate\Support\Facades\Date;

final readonly class BachsWebhookSignatureVerifier
{
    private const string SIGNATURE_VERSION_TWO_HEADER = 'x-bachs-signature-v2';

    private const string SIGNATURE_HEADER = 'x-bachs-signature';

    private const string TIMESTAMP_HEADER = 'x-bachs-timestamp';

    public function __construct(private PaymentConfiguration $paymentConfiguration)
    {
    }

    public function verifyWebhookSignature(string $rawWebhookRequestBody, array $webhookRequestHeaders): bool
    {
        $webhookSecret = $this->paymentConfiguration->getBachsWebhookSecret();

        if ($webhookSecret === null) {
            return false;
        }

        $normalizedHeaders = $this->normalizeHeaders($webhookRequestHeaders);
        [$signedTimestamp, $candidateSignatures] = $this->extractTimestampAndSignatures($normalizedHeaders);

        if ($signedTimestamp === null || $candidateSignatures === [] || ! $this->isTimestampWithinTolerance($signedTimestamp)) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $signedTimestamp.'.'.$rawWebhookRequestBody, $webhookSecret);

        foreach ($candidateSignatures as $candidateSignature) {
            if (hash_equals($expectedSignature, $candidateSignature)) {
                return true;
            }
        }

        return false;
    }

    private function extractTimestampAndSignatures(array $normalizedHeaders): array
    {
        $versionTwoHeader = $normalizedHeaders[self::SIGNATURE_VERSION_TWO_HEADER] ?? null;

        if ($versionTwoHeader !== null) {
            return $this->parseVersionTwoSignatureHeader($versionTwoHeader);
        }

        $signatureHeader = $normalizedHeaders[self::SIGNATURE_HEADER] ?? null;
        $timestampHeader = $normalizedHeaders[self::TIMESTAMP_HEADER] ?? null;

        return [$timestampHeader, $signatureHeader === null ? [] : [$signatureHeader]];
    }

    private function parseVersionTwoSignatureHeader(string $versionTwoHeader): array
    {
        $signedTimestamp = null;
        $candidateSignatures = [];

        foreach (explode(',', $versionTwoHeader) as $headerPart) {
            [$partName, $partValue] = array_pad(explode('=', trim($headerPart), 2), 2, '');

            if ($partName === 't') {
                $signedTimestamp = $partValue;
            } elseif ($partName === 'v1' && $partValue !== '') {
                $candidateSignatures[] = $partValue;
            }
        }

        return [$signedTimestamp, $candidateSignatures];
    }

    private function isTimestampWithinTolerance(string $signedTimestamp): bool
    {
        if (preg_match('/^\d+$/', $signedTimestamp) !== 1) {
            return false;
        }

        $secondsSinceSigning = abs(Date::now()->getTimestamp() - (int) $signedTimestamp);

        return $secondsSinceSigning <= $this->paymentConfiguration->getBachsWebhookSignatureToleranceSeconds();
    }

    private function normalizeHeaders(array $webhookRequestHeaders): array
    {
        $normalizedHeaders = [];

        foreach ($webhookRequestHeaders as $headerName => $headerValue) {
            $firstHeaderValue = is_array($headerValue) ? ($headerValue[0] ?? null) : $headerValue;

            if (is_string($firstHeaderValue)) {
                $normalizedHeaders[strtolower((string) $headerName)] = trim($firstHeaderValue);
            }
        }

        return $normalizedHeaders;
    }
}

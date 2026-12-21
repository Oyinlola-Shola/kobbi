<?php

declare(strict_types=1);

namespace App\Utils;

use App\Errors\AdvertisingEventUnavailableException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

final class AdvertisingServingToken
{
    public function issue(string $campaignId, string $placement): string
    {
        return Crypt::encryptString(json_encode(['id' => (string) Str::uuid(), 'campaignId' => $campaignId,
            'placement' => $placement, 'expiresAt' => now()->addMinutes(10)->timestamp], JSON_THROW_ON_ERROR));
    }

    public function verify(string $token, string $campaignId, string $placement): string
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new AdvertisingEventUnavailableException;
        }
        if (! is_array($payload) || ($payload['campaignId'] ?? null) !== $campaignId || ($payload['placement'] ?? null) !== $placement
            || ! is_string($payload['id'] ?? null) || ! Str::isUuid($payload['id']) || ! is_int($payload['expiresAt'] ?? null)
            || $payload['expiresAt'] < now()->timestamp) {
            throw new AdvertisingEventUnavailableException;
        }

        return $payload['id'];
    }
}

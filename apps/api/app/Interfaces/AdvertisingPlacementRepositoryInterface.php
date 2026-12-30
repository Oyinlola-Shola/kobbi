<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Models\AdvertisingCampaign;
use App\Models\User;
use Illuminate\Support\Collection;
use Closure;

interface AdvertisingPlacementRepositoryInterface
{
    public function transaction(Closure $operation): mixed;

    public function authorizeFunding(User $actor, string $storeId): void;

    public function lockCampaign(string $id, ?string $storeId = null): AdvertisingCampaign;

    public function hasExternalFunding(string $campaign): bool;

    public function reservedCheckoutAmount(string $campaign): int;

    public function funding(string $key): ?object;

    public function recordFunding(AdvertisingCampaign $campaign, string $key, int $amount, string $transactionId): void;

    public function returnUnusedFunding(AdvertisingCampaign $campaign): void;

    public function placements(int $limit): Collection;

    public function eligible(AdvertisingCampaign $campaign): bool;

    public function event(string $servingId, string $type): ?object;

    public function recordEvent(AdvertisingCampaign $campaign, string $servingId, string $type, int $amount, string $transactionId): void;
}

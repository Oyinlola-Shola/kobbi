<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\AdvertisingCampaignResource;
use App\Services\Advertising\Commands\FundAdvertisingCampaignCommand;
use App\Validators\AdvertisingFundingRequest;

final class AdvertisingFundingController extends Controller
{
    public function store(AdvertisingFundingRequest $request, string $storeId, string $campaignId,
        FundAdvertisingCampaignCommand $command): AdvertisingCampaignResource
    {
        return new AdvertisingCampaignResource($command->fundAdvertisingCampaign($request->authenticatedUser(), $storeId,
            $campaignId, $request->validated('amountMinor'), $request->validated('idempotencyKey')));
    }
}

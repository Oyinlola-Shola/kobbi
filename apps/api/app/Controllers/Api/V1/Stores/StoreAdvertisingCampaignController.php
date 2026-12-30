<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\AdvertisingCampaignResource;
use App\Services\AdCampaigns\Commands\PauseAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Commands\ResumeAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Commands\SaveAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Queries\GetStoreAdvertisingCampaignQuery;
use App\Services\AdCampaigns\Queries\ListStoreAdvertisingCampaignsQuery;
use App\Validators\AdvertisingCampaignRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreAdvertisingCampaignController extends Controller
{
    public function index(OwnAccountRequest $request, string $storeId, ListStoreAdvertisingCampaignsQuery $query): AnonymousResourceCollection
    {
        return AdvertisingCampaignResource::collection($query->listStoreAdvertisingCampaigns($request->authenticatedUser(), $storeId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function show(OwnAccountRequest $request, string $storeId, string $campaignId, GetStoreAdvertisingCampaignQuery $query): AdvertisingCampaignResource
    {
        return new AdvertisingCampaignResource($query->getStoreAdvertisingCampaign($request->authenticatedUser(), $storeId, $campaignId));
    }

    public function save(AdvertisingCampaignRequest $request, string $storeId, SaveAdvertisingCampaignCommand $command, ?string $campaignId = null): AdvertisingCampaignResource
    {
        return new AdvertisingCampaignResource($command->saveAdvertisingCampaign($request->authenticatedUser(), $storeId, $campaignId, $request->validated()));
    }

    public function resume(OwnAccountRequest $request, string $storeId, string $campaignId, ResumeAdvertisingCampaignCommand $command): AdvertisingCampaignResource
    {
        return new AdvertisingCampaignResource($command->resumeAdvertisingCampaign($request->authenticatedUser(), $storeId, $campaignId));
    }

    public function pause(OwnAccountRequest $request, string $storeId, string $campaignId, PauseAdvertisingCampaignCommand $command): AdvertisingCampaignResource
    {
        return new AdvertisingCampaignResource($command->pauseAdvertisingCampaign($request->authenticatedUser(), $storeId, $campaignId));
    }
}

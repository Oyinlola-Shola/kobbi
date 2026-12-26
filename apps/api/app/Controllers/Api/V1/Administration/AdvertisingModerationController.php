<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Administration;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Enums\AdvertisingCampaignStatus;
use App\Resources\AdvertisingCampaignResource;
use App\Services\AdCampaigns\Commands\ModerateAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Queries\ListAdvertisingModerationQueueQuery;
use App\Validators\AdvertisingModerationRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class AdvertisingModerationController extends Controller
{
    public function index(OwnAccountRequest $request, ListAdvertisingModerationQueueQuery $query): AnonymousResourceCollection
    {
        return AdvertisingCampaignResource::collection($query->listAdvertisingModerationQueue($request->authenticatedUser(),
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function decide(AdvertisingModerationRequest $request, string $campaignId, ModerateAdvertisingCampaignCommand $command): AdvertisingCampaignResource
    {
        return new AdvertisingCampaignResource($command->moderateAdvertisingCampaign($request->authenticatedUser(), $campaignId,
            AdvertisingCampaignStatus::from($request->validated('status')), $request->validated('reason')));
    }
}

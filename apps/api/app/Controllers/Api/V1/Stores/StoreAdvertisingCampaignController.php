<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\AdCampaigns\Commands\CreateAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Commands\FundAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Commands\UpdateAdvertisingCampaignCommand;
use App\Services\AdCampaigns\Queries\GetAdvertisingCampaignsQuery;
use App\Validators\CreateAdvertisingCampaignRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreAdvertisingCampaignController extends Controller
{
    public function fund(OwnAccountRequest $request, Store $store, string $campaign, FundAdvertisingCampaignCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::AdvertisingManage]);
        Gate::authorize('hasPermission', [$store, StorePermission::FinanceManage]);

        return response()->json(['data' => $command->fundAdvertisingCampaign($store->id, $campaign)]);
    }

    public function index(OwnAccountRequest $request, Store $store, GetAdvertisingCampaignsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::AdvertisingManage]);

        return response()->json(['data' => $query->getAdvertisingCampaigns($store->id)]);
    }

    public function store(CreateAdvertisingCampaignRequest $request, Store $store, CreateAdvertisingCampaignCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::AdvertisingManage]);

        return response()->json(['data' => $command->createAdvertisingCampaign($store->id, $request->validated())], 201);
    }
    public function update(CreateAdvertisingCampaignRequest $request, Store $store, string $campaign, UpdateAdvertisingCampaignCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::AdvertisingManage]);

        return response()->json(['data' => $command->updateAdvertisingCampaign($store->id, $campaign, $request->validated())]);
    }
}

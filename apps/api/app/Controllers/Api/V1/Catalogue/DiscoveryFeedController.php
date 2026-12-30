<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Catalogue;

use App\Controllers\Controller;
use App\Resources\SponsoredPlacementResource;
use App\Services\Advertising\Queries\ListSponsoredPlacementsQuery;
use App\Resources\PublicProductSummaryResource;
use App\Services\Discovery\Commands\RecordDiscoverySearchCommand;
use App\Services\Discovery\Commands\SetDiscoveryStoreFollowCommand;
use App\Services\Discovery\Commands\UpdateDiscoverySearchOptInCommand;
use App\Services\Discovery\Queries\ListDiscoveryFeedQuery;
use App\Validators\DiscoveryFeedRequest;
use App\Validators\DiscoverySearchActivityRequest;
use App\Validators\DiscoverySearchOptInRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DiscoveryFeedController extends Controller
{
    public function index(DiscoveryFeedRequest $request, ListDiscoveryFeedQuery $query, ListSponsoredPlacementsQuery $sponsored): JsonResponse
    {
        $page = $query->listDiscoveryFeed($request->user('sanctum')?->id, $request->pageSize());

        return response()->json(['data' => [
            'products' => PublicProductSummaryResource::collection($page->getCollection())->resolve($request),
            'nextCursor' => $page->nextCursor()?->encode(),
            'sponsored' => SponsoredPlacementResource::collection($sponsored->listSponsoredPlacements())->resolve($request),
        ]]);
    }

    public function updateOptIn(DiscoverySearchOptInRequest $request, UpdateDiscoverySearchOptInCommand $command): Response
    {
        $command->updateDiscoverySearchOptIn($request->user()->id, (bool) $request->validated('searchOptIn'));

        return response()->noContent();
    }

    public function follow(string $storeSlug, Request $request, SetDiscoveryStoreFollowCommand $command): Response
    {
        $command->setDiscoveryStoreFollow($request->user()->id, $storeSlug, true);

        return response()->noContent();
    }

    public function unfollow(string $storeSlug, Request $request, SetDiscoveryStoreFollowCommand $command): Response
    {
        $command->setDiscoveryStoreFollow($request->user()->id, $storeSlug, false);

        return response()->noContent();
    }

    public function recordSearch(DiscoverySearchActivityRequest $request, RecordDiscoverySearchCommand $command): Response
    {
        $command->recordDiscoverySearch($request->user()->id, $request->validated('query'));

        return response()->noContent();
    }
}

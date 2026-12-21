<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Marketplace;

use App\Controllers\Controller;
use App\Services\AdCampaigns\Queries\GetSponsoredAdvertisingCampaignsQuery;
use App\Validators\SponsoredAdvertisingRequest;
use Illuminate\Http\JsonResponse;

final class SponsoredAdvertisingController extends Controller
{
    public function index(SponsoredAdvertisingRequest $request, GetSponsoredAdvertisingCampaignsQuery $query): JsonResponse
    {
        $data = $request->validated();

        return response()->json(['data' => $query->getSponsoredAdvertisingCampaigns(
            $data['placement'], $data['q'] ?? null, $data['productId'] ?? null,
        )])->header('Cache-Control', 'no-store');
    }
}

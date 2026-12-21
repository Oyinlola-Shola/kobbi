<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Deliveries\Queries\GetBuyerTrackingQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class BuyerTrackingController extends Controller
{
    public function show(OwnAccountRequest $request, string $order, GetBuyerTrackingQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getBuyerTracking($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }
}

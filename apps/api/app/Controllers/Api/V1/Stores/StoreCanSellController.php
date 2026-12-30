<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Stores\Queries\CheckStoreCanSellQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class StoreCanSellController extends Controller
{
    public function show(OwnAccountRequest $request, string $storeId, CheckStoreCanSellQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->checkStoreCanSell($request->authenticatedUser(), $storeId)]);
    }
}

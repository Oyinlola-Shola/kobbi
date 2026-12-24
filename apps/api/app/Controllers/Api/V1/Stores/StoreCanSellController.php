<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Stores\Queries\CheckStoreCanSellQuery;

final class StoreCanSellController
{
    public function index(Request $request, CheckStoreCanSellQuery $query): JsonResponse
    {
        $canSell = $query->checkStoreCanSell($request->user());
        return response()->json(['data' => ['canSell' => $canSell]]);
    }
}

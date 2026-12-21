<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Orders\Commands\CancelBuyerOrderCommand;
use App\Services\Orders\Queries\GetBuyerOrderQuery;
use App\Services\Orders\Queries\GetBuyerOrdersQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class BuyerOrderController extends Controller
{
    public function index(OwnAccountRequest $request, GetBuyerOrdersQuery $query): JsonResponse
    {
        return response()->json($query->getBuyerOrders($request->authenticatedUser()->id))->header('Cache-Control', 'no-store');
    }

    public function show(OwnAccountRequest $request, string $order, GetBuyerOrderQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getBuyerOrder($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }

    public function cancel(OwnAccountRequest $request, string $order, CancelBuyerOrderCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->cancelBuyerOrder($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Refunds\Queries\ListBuyerOrderRefundsQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class OrderRefundController extends Controller
{
    public function index(OwnAccountRequest $request, string $orderId, ListBuyerOrderRefundsQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->listBuyerOrderRefunds($request->authenticatedUser(), $orderId)]);
    }
}

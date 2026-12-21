<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Refunds\Queries\GetBuyerOrderRefundsQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class OrderRefundController extends Controller
{
    public function index(OwnAccountRequest $request, string $order, GetBuyerOrderRefundsQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getBuyerOrderRefunds($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }
}

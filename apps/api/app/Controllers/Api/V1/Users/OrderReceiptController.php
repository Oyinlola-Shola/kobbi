<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\OrderReceipts\Commands\ConfirmOrderReceiptCommand;
use App\Services\OrderReceipts\Queries\GetOrderReceiptQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class OrderReceiptController extends Controller
{
    public function show(OwnAccountRequest $request, string $order, GetOrderReceiptQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getOrderReceipt($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }

    public function store(OwnAccountRequest $request, string $order, ConfirmOrderReceiptCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->confirmOrderReceipt($request->authenticatedUser()->id, $order)])
            ->header('Cache-Control', 'no-store');
    }
}

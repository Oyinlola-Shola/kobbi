<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Payments\Queries\GetBuyerPaymentStatusQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class PaymentStatusController extends Controller
{
    public function show(OwnAccountRequest $request, string $payment, GetBuyerPaymentStatusQuery $query): JsonResponse
    {
        return response()->json(['data' => $query->getBuyerPaymentStatus($request->authenticatedUser()->id, $payment)])
            ->header('Cache-Control', 'no-store');
    }
}

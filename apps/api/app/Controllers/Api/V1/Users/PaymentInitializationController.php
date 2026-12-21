<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Payments\Commands\InitializePaymentCommand;
use App\Validators\PaymentInitializationRequest;
use Illuminate\Http\JsonResponse;

final class PaymentInitializationController extends Controller
{
    public function store(PaymentInitializationRequest $request, InitializePaymentCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->initializePayment($request->authenticatedUser()->id, $request->validated('orderId'))])
            ->header('Cache-Control', 'no-store');
    }
}

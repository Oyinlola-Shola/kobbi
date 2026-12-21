<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Users;

use App\Controllers\Controller;
use App\Services\Checkouts\Commands\CheckoutStoreCartCommand;
use App\Validators\CheckoutRequest;
use Illuminate\Http\JsonResponse;

final class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, CheckoutStoreCartCommand $command): JsonResponse
    {
        return response()->json(['data' => $command->checkoutStoreCart(
            $request->authenticatedUser()->id, $request->validated(),
        )], 201)->header('Cache-Control', 'no-store');
    }
}

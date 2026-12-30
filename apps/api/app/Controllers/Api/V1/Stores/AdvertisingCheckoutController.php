<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Advertising\Commands\StartAdvertisingCheckoutCommand;
use App\Validators\AdvertisingFundingRequest;
use Illuminate\Http\JsonResponse;

final class AdvertisingCheckoutController extends Controller
{
    public function store(AdvertisingFundingRequest $request, string $storeId, string $campaignId,
        StartAdvertisingCheckoutCommand $command): JsonResponse
    {
        $checkout = $command->startAdvertisingCheckout($request->authenticatedUser(), $storeId, $campaignId,
            $request->validated('amountMinor'), $request->validated('idempotencyKey'));

        return response()->json(['data' => ['id' => $checkout->id, 'status' => $checkout->status,
            'amountMinor' => (int) $checkout->amount_minor, 'currency' => $checkout->currency, 'checkoutUrl' => $checkout->checkout_url]]);
    }
}

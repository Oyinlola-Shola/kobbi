<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\StoreBilling\Queries\GetStoreOpeningPaymentQuery;
use App\Services\StoreBilling\Commands\StartStoreOpeningPaymentCommand;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;

final class StoreOpeningPaymentController extends Controller
{
    public function show(OwnAccountRequest $request, string $storeId, GetStoreOpeningPaymentQuery $query): JsonResponse
    {
        return $this->respond($query->getStoreOpeningPayment($request->authenticatedUser(), $storeId));
    }

    public function store(OwnAccountRequest $request, string $storeId, StartStoreOpeningPaymentCommand $command): JsonResponse
    {
        return $this->respond($command->startStoreOpeningPayment($request->authenticatedUser(), $storeId));
    }

    private function respond(?object $payment): JsonResponse
    {
        return response()->json(['data' => $payment === null ? null : [
            'id' => $payment->id, 'status' => $payment->status, 'amountMinor' => (int) $payment->amount_minor,
            'currency' => $payment->currency, 'checkoutUrl' => $payment->checkout_url, 'paidAt' => $payment->paid_at,
        ]]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\StoreBilling\Commands\CreateStoreBillingPortalCommand;
use App\Services\StoreBilling\Commands\StartStoreSubscriptionCommand;
use App\Services\StoreBilling\Queries\GetStoreSubscriptionQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreBillingPortalRequest;
use Illuminate\Http\JsonResponse;

final class StoreSubscriptionController extends Controller
{
    public function show(OwnAccountRequest $request, string $storeId, GetStoreSubscriptionQuery $query): JsonResponse
    {
        return $this->respond($query->getStoreSubscription($request->authenticatedUser(), $storeId));
    }

    public function store(OwnAccountRequest $request, string $storeId, StartStoreSubscriptionCommand $command): JsonResponse
    {
        return $this->respond($command->startStoreSubscription($request->authenticatedUser(), $storeId));
    }

    public function portal(StoreBillingPortalRequest $request, string $storeId, CreateStoreBillingPortalCommand $command): JsonResponse
    {
        $url = $command->createStoreBillingPortal($request->authenticatedUser(), $storeId,
            $request->validated('password'), $request->validated('code'));

        return response()->json(['data' => ['url' => $url]]);
    }

    private function respond(?object $subscription): JsonResponse
    {
        return response()->json(['data' => $subscription === null ? null : [
            'id' => $subscription->id, 'status' => $subscription->status, 'amountMinor' => (int) $subscription->amount_minor,
            'currency' => $subscription->currency, 'checkoutUrl' => $subscription->checkout_url,
            'periodEnd' => $subscription->period_end, 'cancelAtPeriodEnd' => (bool) $subscription->cancel_at_period_end,
        ]]);
    }
}

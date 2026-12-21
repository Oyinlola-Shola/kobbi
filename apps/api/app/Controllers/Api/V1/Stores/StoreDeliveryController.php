<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Deliveries\Commands\CreateDeliveryCommand;
use App\Services\Deliveries\Commands\MarkDeliveryDeliveredCommand;
use App\Services\Deliveries\Queries\GetStoreDeliveriesQuery;
use App\Validators\CreateDeliveryRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreDeliveryController extends Controller
{
    public function index(OwnAccountRequest $request, Store $store, GetStoreDeliveriesQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::DeliveriesManage]);

        return response()->json(['data' => $query->getStoreDeliveries($store->id)])->header('Cache-Control', 'no-store');
    }

    public function store(CreateDeliveryRequest $request, Store $store, CreateDeliveryCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::DeliveriesManage]);
        $data = $request->validated();

        return response()->json(['data' => $command->createDelivery($store->id, $data['orderId'], $data['carrier'], $data['trackingNumber'])], 201);
    }
    public function delivered(OwnAccountRequest $request, Store $store, string $delivery, MarkDeliveryDeliveredCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::DeliveriesManage]);

        return response()->json(['data' => $command->markDeliveryDelivered($store->id, $delivery)]);
    }
}

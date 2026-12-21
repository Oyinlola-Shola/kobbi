<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Orders\Queries\GetStoreOrderQuery;
use App\Services\Orders\Queries\GetStoreOrdersQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreOrderController extends Controller
{
    public function index(OwnAccountRequest $request, Store $store, GetStoreOrdersQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::OrdersView]);

        return response()->json($query->getStoreOrders($store->id))->header('Cache-Control', 'no-store');
    }

    public function show(OwnAccountRequest $request, Store $store, string $order, GetStoreOrderQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::OrdersView]);

        return response()->json(['data' => $query->getStoreOrder($store->id, $order)])->header('Cache-Control', 'no-store');
    }
}

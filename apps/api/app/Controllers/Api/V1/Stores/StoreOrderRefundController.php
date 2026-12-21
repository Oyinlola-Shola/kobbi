<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Refunds\Queries\GetStoreOrderRefundsQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreOrderRefundController extends Controller
{
    public function index(Store $store, string $order, GetStoreOrderRefundsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::OrdersView]);

        return response()->json(['data' => $query->getStoreOrderRefunds($store->id, $order)])->header('Cache-Control', 'no-store');
    }
}

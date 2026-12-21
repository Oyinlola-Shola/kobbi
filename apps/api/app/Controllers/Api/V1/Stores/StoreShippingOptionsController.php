<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Shipping\Commands\ReplaceStoreShippingOptionsCommand;
use App\Services\Shipping\Queries\GetStoreShippingOptionsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreShippingOptionsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreShippingOptionsController extends Controller
{
    public function index(OwnAccountRequest $request, Store $store, GetStoreShippingOptionsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::DeliveriesManage]);

        return response()->json(['data' => $query->getStoreShippingOptions($store->id)])->header('Cache-Control', 'no-store');
    }

    public function update(StoreShippingOptionsRequest $request, Store $store, ReplaceStoreShippingOptionsCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::DeliveriesManage]);

        return response()->json(['data' => $command->replaceStoreShippingOptions($store->id, $request->validated('options'))]);
    }
}

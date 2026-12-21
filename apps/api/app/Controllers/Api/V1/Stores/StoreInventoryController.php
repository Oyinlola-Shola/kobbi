<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Resources\StockMovementResource;
use App\Services\Inventory\Commands\AdjustStoreInventoryCommand;
use App\Services\Inventory\Queries\GetStoreInventoryQuery;
use App\Services\StockMovements\Queries\GetStoreStockMovementsQuery;
use App\Validators\AdjustStoreInventoryRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreInventoryController extends Controller
{
    public function movements(OwnAccountRequest $request, Store $store, GetStoreStockMovementsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::InventoryManage]);

        return StockMovementResource::collection($query->getStoreStockMovements($store->id))
            ->response()->header('Cache-Control', 'no-store');
    }

    public function index(OwnAccountRequest $request, Store $store, GetStoreInventoryQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::InventoryManage]);
        $items = $query->getStoreInventory($store->id);

        return response()->json(['data' => $items->getCollection()->map(static fn ($item): array => [
            'variantId' => $item->product_variant_id,
            'quantityOnHand' => (int) $item->quantity_on_hand,
            'quantityReserved' => (int) $item->quantity_reserved,
        ]), 'meta' => ['currentPage' => $items->currentPage(), 'lastPage' => $items->lastPage(),
            'total' => $items->total()]], 200)->header('Cache-Control', 'no-store');
    }

    public function adjust(
        AdjustStoreInventoryRequest $request,
        Store $store,
        string $variant,
        AdjustStoreInventoryCommand $command,
    ): JsonResponse {
        Gate::authorize('hasPermission', [$store, StorePermission::InventoryManage]);
        $data = $request->validated();

        return response()->json(['data' => $command->adjustStoreInventory(
            $store->id, $variant, $data['delta'], $data['reason'], $request->authenticatedUser(),
        )], 201)->header('Cache-Control', 'no-store');
    }
}

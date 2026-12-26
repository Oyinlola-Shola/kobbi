<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Constants\PaginationLimits;
use App\Resources\StoreInventoryResource;
use App\Resources\StockMovementResource;
use App\Services\Inventory\Commands\AdjustStoreInventoryCommand;
use App\Services\Inventory\Queries\ListStoreInventoryQuery;
use App\Services\Inventory\Queries\ListStockMovementsQuery;
use App\Validators\AdjustStoreInventoryRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreInventoryController extends Controller
{
    public function index(string $storeId, OwnAccountRequest $request, ListStoreInventoryQuery $query): AnonymousResourceCollection
    {
        return StoreInventoryResource::collection(
            $query->listStoreInventory(
                $request->authenticatedUser(), $storeId,
                $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE),
            ),
        );
    }

    public function movements(string $storeId, OwnAccountRequest $request, ListStockMovementsQuery $query, ?string $variantId = null): JsonResponse
    {
        $movements = $query->listStockMovements($request->authenticatedUser(), $storeId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE), $variantId);

        return response()->json(['data' => StockMovementResource::collection(collect($movements->items()))->resolve($request), 'nextCursor' => $movements->nextCursor()?->encode()]);
    }

    public function adjust(string $storeId, string $variantId, AdjustStoreInventoryRequest $request, AdjustStoreInventoryCommand $command): JsonResponse
    {
        $inventory = $command->adjustStoreInventory(
            $request->authenticatedUser(), $storeId, $variantId,
            (int) $request->validated('quantityChange'), $request->validated('reason'),
        );
        return response()->json(['data' => [
            'variantId' => $inventory->product_variant_id,
            'quantityOnHand' => $inventory->quantity_on_hand,
            'quantityReserved' => $inventory->quantity_reserved,
        ]]);
    }
}

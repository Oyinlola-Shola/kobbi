<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Constants\PaginationLimits;
use App\Resources\StoreInventoryResource;
use App\Services\Inventory\Commands\AdjustStoreInventoryCommand;
use App\Services\Inventory\Queries\ListStoreInventoryQuery;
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

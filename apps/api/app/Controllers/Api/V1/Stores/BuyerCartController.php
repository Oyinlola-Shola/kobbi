<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Services\Carts\Commands\UpdateBuyerCartItemCommand;
use App\Services\Carts\Commands\DeleteBuyerCartCommand;
use App\Validators\BuyerCartQuantityRequest;
use Illuminate\Http\Response;
use App\Resources\BuyerCartResource;
use App\Validators\OwnAccountRequest;
use App\Validators\BuyerCartItemRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Services\Carts\Queries\ListBuyerCartsQuery;
use App\Services\Carts\Queries\GetBuyerCartQuery;
use App\Services\Carts\Commands\SetBuyerCartItemCommand;
use App\Services\Carts\Commands\RemoveBuyerCartItemCommand;

final class BuyerCartController extends Controller
{
    public function index(OwnAccountRequest $request, ListBuyerCartsQuery $query): AnonymousResourceCollection
    {
        return BuyerCartResource::collection($query->listBuyerCarts($request->authenticatedUser()));
    }

    public function show(OwnAccountRequest $request, string $storeId, GetBuyerCartQuery $query): BuyerCartResource
    {
        return new BuyerCartResource($query->getBuyerCart($request->authenticatedUser(), $storeId));
    }

    public function setItem(BuyerCartItemRequest $request, string $storeId, SetBuyerCartItemCommand $command): BuyerCartResource
    {
        return new BuyerCartResource($command->setBuyerCartItem($request->authenticatedUser(), $storeId,
            $request->validated('variantId'), (int) $request->validated('quantity')));
    }

    public function updateItem(BuyerCartQuantityRequest $request, string $storeId, string $itemId, UpdateBuyerCartItemCommand $command): BuyerCartResource
    {
        return new BuyerCartResource($command->updateBuyerCartItem($request->authenticatedUser(), $storeId, $itemId,
            (int) $request->validated('quantity')));
    }

    public function destroy(OwnAccountRequest $request, string $storeId, DeleteBuyerCartCommand $command): Response
    {
        $command->deleteBuyerCart($request->authenticatedUser(), $storeId);

        return response()->noContent();
    }

    public function removeItem(OwnAccountRequest $request, string $storeId, string $itemId, RemoveBuyerCartItemCommand $command): BuyerCartResource
    {
        return new BuyerCartResource($command->removeBuyerCartItem($request->authenticatedUser(), $storeId, $itemId));
    }
}

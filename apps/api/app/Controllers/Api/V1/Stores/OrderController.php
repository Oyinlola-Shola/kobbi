<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Resources\MarketplaceOrderResource;
use App\Services\Orders\Commands\CancelBuyerOrderCommand;
use App\Services\Orders\Queries\GetBuyerOrderQuery;
use App\Services\Orders\Queries\GetStoreOrderQuery;
use App\Services\Orders\Queries\ListBuyerOrdersQuery;
use App\Services\Orders\Queries\ListStoreOrdersQuery;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController extends Controller
{
    public function index(OwnAccountRequest $request, ListBuyerOrdersQuery $query): AnonymousResourceCollection
    {
        return MarketplaceOrderResource::collection($query->listBuyerOrders($request->authenticatedUser(),
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function show(OwnAccountRequest $request, string $orderId, GetBuyerOrderQuery $query): MarketplaceOrderResource
    {
        return new MarketplaceOrderResource($query->getBuyerOrder($request->authenticatedUser(), $orderId));
    }

    public function cancel(OwnAccountRequest $request, string $orderId, CancelBuyerOrderCommand $command): MarketplaceOrderResource
    {
        return new MarketplaceOrderResource($command->cancelBuyerOrder($request->authenticatedUser(), $orderId));
    }

    public function storeIndex(OwnAccountRequest $request, string $storeId, ListStoreOrdersQuery $query): AnonymousResourceCollection
    {
        return MarketplaceOrderResource::collection($query->listStoreOrders($request->authenticatedUser(), $storeId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function storeShow(OwnAccountRequest $request, string $storeId, string $orderId, GetStoreOrderQuery $query): MarketplaceOrderResource
    {
        return new MarketplaceOrderResource($query->getStoreOrder($request->authenticatedUser(), $storeId, $orderId));
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Constants\PaginationLimits;
use App\Controllers\Controller;
use App\Enums\DeliveryAction;
use App\Resources\MarketplaceOrderResource;
use App\Resources\OrderDeliveryResource;
use App\Services\Fulfilment\Commands\RecordOrderDeliveryCommand;
use App\Services\Fulfilment\Queries\GetOrderTrackingQuery;
use App\Services\Fulfilment\Queries\ListStoreDeliveriesQuery;
use App\Services\OrderReceipts\Commands\ConfirmOrderReceiptCommand;
use App\Validators\OrderDeliveryRequest;
use App\Validators\OwnAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderDeliveryController extends Controller
{
    public function index(OwnAccountRequest $request, string $storeId, ListStoreDeliveriesQuery $query): AnonymousResourceCollection
    {
        return OrderDeliveryResource::collection($query->listStoreDeliveries($request->authenticatedUser(), $storeId,
            $request->integer('perPage', PaginationLimits::DEFAULT_PER_PAGE)));
    }

    public function store(OrderDeliveryRequest $request, string $storeId, RecordOrderDeliveryCommand $command): MarketplaceOrderResource
    {
        return new MarketplaceOrderResource($command->recordOrderDelivery($request->authenticatedUser(), $storeId,
            $request->validated('orderId'), DeliveryAction::from($request->validated('action')), $request->validated('trackingReference')));
    }

    public function tracking(OwnAccountRequest $request, string $orderId, GetOrderTrackingQuery $query): JsonResponse
    {
        $delivery = $query->getOrderTracking($request->authenticatedUser(), $orderId);

        return response()->json(['data' => $delivery === null ? null : (new OrderDeliveryResource($delivery))->resolve($request)]);
    }

    public function receipt(OwnAccountRequest $request, string $orderId, ConfirmOrderReceiptCommand $command): MarketplaceOrderResource
    {
        return new MarketplaceOrderResource($command->confirmOrderReceipt($request->authenticatedUser(), $orderId));
    }
}

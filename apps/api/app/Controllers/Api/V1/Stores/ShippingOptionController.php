<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\ShippingOptionResource;
use App\Services\Shipping\Commands\SaveShippingOptionCommand;
use App\Services\Shipping\Queries\ListCartDeliveryOptionsQuery;
use App\Services\Shipping\Queries\ListStoreShippingOptionsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\ShippingOptionRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ShippingOptionController extends Controller
{
    public function index(OwnAccountRequest $request, string $storeId, ListStoreShippingOptionsQuery $query): AnonymousResourceCollection
    {
        return ShippingOptionResource::collection($query->listStoreShippingOptions($request->authenticatedUser(), $storeId));
    }

    public function deliveryOptions(OwnAccountRequest $request, string $storeId, ListCartDeliveryOptionsQuery $query): AnonymousResourceCollection
    {
        return ShippingOptionResource::collection($query->listCartDeliveryOptions($request->authenticatedUser(), $storeId));
    }

    public function save(ShippingOptionRequest $request, string $storeId, SaveShippingOptionCommand $command, ?string $optionId = null): ShippingOptionResource
    {
        $data = $request->validated();

        return new ShippingOptionResource($command->saveShippingOption($request->authenticatedUser(), $storeId, $optionId, [
            'name' => $data['name'], 'country_code' => $data['countryCode'], 'price_minor' => $data['priceMinor'],
            'currency' => $data['currency'], 'active' => $data['active'],
        ]));
    }
}

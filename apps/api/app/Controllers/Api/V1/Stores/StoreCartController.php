<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\StoreCartResource;
use App\Services\Carts\Commands\PriceStoreCartsCommand;
use App\Validators\PriceStoreCartsRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreCartController extends Controller
{
    public function store(PriceStoreCartsRequest $request, PriceStoreCartsCommand $command): AnonymousResourceCollection
    {
        return StoreCartResource::collection($command->priceStoreCarts($request->validated('lines')));
    }
}

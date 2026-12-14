<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\StoreCollection;
use App\Resources\StoreResource;
use App\Services\Stores\Commands\CreateStoreCommand;
use App\Services\Stores\Dtos\CreateStoreData;
use App\Services\Stores\Queries\ListOwnedStoresQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreApplicationRequest;
use Illuminate\Http\JsonResponse;

final class StoreController extends Controller
{
    public function index(OwnAccountRequest $request, ListOwnedStoresQuery $query): StoreCollection
    {
        return new StoreCollection($query->listOwnedStores($request->authenticatedUser()));
    }

    public function store(StoreApplicationRequest $request, CreateStoreCommand $command): JsonResponse
    {
        $store = $command->createStore(
            $request->authenticatedUser(),
            new CreateStoreData($request->validated('name')),
        );

        return (new StoreResource($store))->response()->setStatusCode(201);
    }
}

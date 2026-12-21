<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Services\Collections\Commands\ArchiveStoreCollectionCommand;
use App\Services\Collections\Commands\CreateStoreCollectionCommand;
use App\Services\Collections\Commands\UpdateStoreCollectionCommand;
use App\Services\Collections\Queries\GetStoreCollectionsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreCollectionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

final class StoreCollectionController extends Controller
{
    public function index(OwnAccountRequest $request, Store $store, GetStoreCollectionsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return response()->json($query->getStoreCollections($store->id))->header('Cache-Control', 'no-store');
    }

    public function store(StoreCollectionRequest $request, Store $store, CreateStoreCollectionCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return response()->json(['data' => $command->createStoreCollection($store->id, $request->validated('name'))], 201);
    }

    public function update(StoreCollectionRequest $request, Store $store, string $collection, UpdateStoreCollectionCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);
        $data = $request->validated();

        return response()->json(['data' => $command->updateStoreCollection(
            $store->id, $collection, $data['name'], (bool) ($data['published'] ?? false), $data['productIds'] ?? [],
        )]);
    }

    public function destroy(OwnAccountRequest $request, Store $store, string $collection, ArchiveStoreCollectionCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);
        $command->archiveStoreCollection($store->id, $collection);

        return response()->json(null, 204);
    }
}

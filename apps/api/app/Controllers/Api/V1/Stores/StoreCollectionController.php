<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\StoreCollectionResource;
use App\Services\Collections\Commands\CreateStoreCollectionCommand;
use App\Services\Collections\Commands\PublishStoreCollectionCommand;
use App\Services\Collections\Commands\UnpublishStoreCollectionCommand;
use App\Services\Collections\Commands\UpdateStoreCollectionCommand;
use App\Services\Collections\Dtos\StoreCollectionData;
use App\Services\Collections\Queries\ListStoreCollectionsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\StoreCollectionRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreCollectionController extends Controller
{
    public function index(string $storeId, OwnAccountRequest $request, ListStoreCollectionsQuery $query): AnonymousResourceCollection
    {
        return StoreCollectionResource::collection($query->listStoreCollections($request->authenticatedUser(), $storeId));
    }

    public function store(string $storeId, StoreCollectionRequest $request, CreateStoreCollectionCommand $command): StoreCollectionResource
    {
        return new StoreCollectionResource($command->createStoreCollection(
            $request->authenticatedUser(), $storeId, $this->collectionData($request),
        ));
    }

    public function update(string $storeId, string $collectionId, StoreCollectionRequest $request, UpdateStoreCollectionCommand $command): StoreCollectionResource
    {
        return new StoreCollectionResource($command->updateStoreCollection(
            $request->authenticatedUser(), $storeId, $collectionId, $this->collectionData($request),
        ));
    }

    public function publish(string $storeId, string $collectionId, OwnAccountRequest $request, PublishStoreCollectionCommand $command): StoreCollectionResource
    {
        return new StoreCollectionResource($command->publishStoreCollection(
            $request->authenticatedUser(), $storeId, $collectionId,
        ));
    }

    public function unpublish(string $storeId, string $collectionId, OwnAccountRequest $request, UnpublishStoreCollectionCommand $command): StoreCollectionResource
    {
        return new StoreCollectionResource($command->unpublishStoreCollection(
            $request->authenticatedUser(), $storeId, $collectionId,
        ));
    }

    private function collectionData(StoreCollectionRequest $request): StoreCollectionData
    {
        $data = $request->validated();
        return new StoreCollectionData($data['name'], $data['description'] ?? null, $data['productIds']);
    }
}

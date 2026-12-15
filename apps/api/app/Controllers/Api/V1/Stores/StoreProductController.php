<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\ProductDraftResource;
use App\Services\Products\Commands\CreateProductDraftCommand;
use App\Services\Products\Commands\UpdateProductDraftCommand;
use App\Services\Products\Commands\PublishProductCommand;
use App\Services\Products\Commands\UnpublishProductCommand;
use App\Services\Products\Commands\ArchiveProductCommand;
use App\Services\Products\Dtos\CreateProductDraftData;
use App\Services\Products\Dtos\UpdateProductDraftData;
use App\Services\Products\Queries\ListStoreProductDraftsQuery;
use App\Types\Money;
use App\Validators\CreateProductDraftRequest;
use App\Validators\OwnAccountRequest;
use App\Validators\UpdateProductDraftRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class StoreProductController extends Controller
{
    public function index(string $storeId, OwnAccountRequest $request, ListStoreProductDraftsQuery $query): AnonymousResourceCollection
    {
        return ProductDraftResource::collection($query->listStoreProductDrafts($request->authenticatedUser(), $storeId));
    }

    public function publish(string $storeId, string $productId, OwnAccountRequest $request, PublishProductCommand $command): ProductDraftResource
    {
        return new ProductDraftResource($command->publishProduct($request->authenticatedUser(), $storeId, $productId));
    }

    public function unpublish(string $storeId, string $productId, OwnAccountRequest $request, UnpublishProductCommand $command): ProductDraftResource
    {
        return new ProductDraftResource($command->unpublishProduct($request->authenticatedUser(), $storeId, $productId));
    }

    public function archive(string $storeId, string $productId, OwnAccountRequest $request, ArchiveProductCommand $command): ProductDraftResource
    {
        return new ProductDraftResource($command->archiveProduct($request->authenticatedUser(), $storeId, $productId));
    }

    public function update(string $storeId, string $productId, UpdateProductDraftRequest $request, UpdateProductDraftCommand $command): ProductDraftResource
    {
        $data = $request->validated();
        $product = $command->updateProductDraft(
            $request->authenticatedUser(), $storeId, $productId,
            new UpdateProductDraftData(
                trim($data['name']), trim($data['description']),
                Money::fromMinorUnits((int) $data['price']['amountMinor'], $data['price']['currency']),
                (int) $data['quantity'], $data['quantityChangeReason'] ?? null,
                $data['photoMediaFileIds'] ?? null,
                $data['attributes'] ?? null,
                $data['categoryId'] ?? null,
                $data['brandId'] ?? null,
                array_key_exists('categoryId', $data),
                array_key_exists('brandId', $data),
            ),
        );
        return new ProductDraftResource($product);
    }

    public function store(string $storeId, CreateProductDraftRequest $request, CreateProductDraftCommand $command): JsonResponse
    {
        $data = $request->validated();
        $product = $command->createProductDraft(
            $request->authenticatedUser(), $storeId,
            new CreateProductDraftData(
                trim($data['name']), trim($data['description']),
                Money::fromMinorUnits((int) $data['price']['amountMinor'], $data['price']['currency']),
                (int) $data['quantity'], $data['categoryId'] ?? null, $data['brandId'] ?? null,
                $data['photoMediaFileIds'],
                $data['attributes'] ?? [],
            ),
        );
        return (new ProductDraftResource($product))->response()->setStatusCode(201);
    }
}

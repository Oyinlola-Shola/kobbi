<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Enums\StorePermission;
use App\Models\Store;
use App\Resources\StoreProductResource;
use App\Services\ProductImages\Commands\ReplaceStoreProductImagesCommand;
use App\Services\Products\Commands\ArchiveStoreProductCommand;
use App\Services\Products\Commands\ArchiveStoreProductVariantCommand;
use App\Services\Products\Commands\CreateStoreProductCommand;
use App\Services\Products\Commands\CreateStoreProductVariantCommand;
use App\Services\Products\Commands\ReplaceStoreProductCategoriesCommand;
use App\Services\Products\Commands\SetStoreProductPublicationCommand;
use App\Services\Products\Commands\UpdateStoreProductCommand;
use App\Services\Products\Commands\UpdateStoreProductVariantCommand;
use App\Services\Products\Queries\GetStoreProductQuery;
use App\Services\Products\Queries\GetStoreProductsQuery;
use App\Services\Products\Queries\GetStoreProductVariantsQuery;
use App\Validators\OwnAccountRequest;
use App\Validators\ReplaceProductCategoriesRequest;
use App\Validators\ReplaceProductImagesRequest;
use App\Validators\StoreProductPublicationRequest;
use App\Validators\StoreProductRequest;
use App\Validators\StoreProductVariantRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class StoreProductController extends Controller
{
    public function categories(ReplaceProductCategoriesRequest $request, Store $store, string $product, ReplaceStoreProductCategoriesCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);
        $command->replaceStoreProductCategories($store->id, $product, $request->validated('categoryIds'));

        return response()->json(null, 204);
    }

    public function destroyVariant(OwnAccountRequest $request, Store $store, string $product, string $variant, ArchiveStoreProductVariantCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);
        $command->archiveStoreProductVariant($store->id, $product, $variant);

        return response()->json(null, 204);
    }

    public function createVariant(StoreProductVariantRequest $request, Store $store, string $product, CreateStoreProductVariantCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return response()->json(['data' => $command->createStoreProductVariant(
            $store->id, $product, $request->validated('name'),
        )], 201)->header('Cache-Control', 'no-store');
    }

    public function updateVariant(StoreProductVariantRequest $request, Store $store, string $product, string $variant, UpdateStoreProductVariantCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return response()->json(['data' => $command->updateStoreProductVariant(
            $store->id, $product, $variant, $request->validated('name'),
        )])->header('Cache-Control', 'no-store');
    }

    public function show(OwnAccountRequest $request, Store $store, string $product, GetStoreProductQuery $query): StoreProductResource
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return new StoreProductResource($query->getStoreProduct($store->id, $product));
    }

    public function variants(OwnAccountRequest $request, Store $store, string $product, GetStoreProductVariantsQuery $query): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return response()->json(['data' => $query->getStoreProductVariants($store->id, $product)])
            ->header('Cache-Control', 'no-store');
    }

    public function publication(StoreProductPublicationRequest $request, Store $store, string $product, SetStoreProductPublicationCommand $command): StoreProductResource
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return new StoreProductResource($command->setStoreProductPublication($store->id, $product, (bool) $request->validated('published')));
    }

    public function destroy(OwnAccountRequest $request, Store $store, string $product, ArchiveStoreProductCommand $command): StoreProductResource
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return new StoreProductResource($command->archiveStoreProduct($store->id, $product));
    }

    public function images(
        ReplaceProductImagesRequest $request,
        Store $store,
        string $product,
        ReplaceStoreProductImagesCommand $command,
    ): JsonResponse {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return response()->json(['data' => $command->replaceStoreProductImages(
            $store->id, $product, $request->validated('mediaFileIds'),
        )])->header('Cache-Control', 'no-store');
    }

    public function index(OwnAccountRequest $request, Store $store, GetStoreProductsQuery $query): AnonymousResourceCollection
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return StoreProductResource::collection($query->getStoreProducts($store->id, 25));
    }

    public function store(StoreProductRequest $request, Store $store, CreateStoreProductCommand $command): JsonResponse
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return (new StoreProductResource($command->createStoreProduct($store->id, $request->validated())))
            ->response()->setStatusCode(201)->header('Cache-Control', 'no-store');
    }

    public function update(StoreProductRequest $request, Store $store, string $product, UpdateStoreProductCommand $command): StoreProductResource
    {
        Gate::authorize('hasPermission', [$store, StorePermission::ProductsManage]);

        return new StoreProductResource($command->updateStoreProduct($store->id, $product, $request->validated()));
    }
}

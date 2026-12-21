<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stores;

use App\Controllers\Controller;
use App\Resources\ProductDraftResource;
use App\Services\ProductVariants\Commands\CreateProductVariantCommand;
use App\Services\ProductVariants\Commands\UpdateProductVariantCommand;
use App\Services\ProductVariants\Commands\ArchiveProductVariantCommand;
use App\Services\ProductVariants\Dtos\CreateProductVariantData;
use App\Services\ProductVariants\Dtos\UpdateProductVariantData;
use App\Types\Money;
use App\Validators\CreateProductVariantRequest;
use App\Validators\UpdateProductVariantRequest;
use App\Validators\OwnAccountRequest;

final class StoreProductVariantController extends Controller
{
    public function store(string $storeId, string $productId, CreateProductVariantRequest $request, CreateProductVariantCommand $command): ProductDraftResource
    {
        $data = $request->validated();
        $product = $command->createProductVariant(
            $request->authenticatedUser(), $storeId, $productId,
            new CreateProductVariantData(
                $data['name'], $data['sku'] ?? null,
                Money::fromMinorUnits((int) $data['price']['amountMinor'], $data['price']['currency']),
                (int) $data['quantity'],
                isset($data['compareAtPriceMinor']) ? (int) $data['compareAtPriceMinor'] : null,
            ),
        );
        return new ProductDraftResource($product);
    }

    public function update(string $storeId, string $productId, string $variantId, UpdateProductVariantRequest $request, UpdateProductVariantCommand $command): ProductDraftResource
    {
        $data = $request->validated();
        $product = $command->updateProductVariant(
            $request->authenticatedUser(), $storeId, $productId, $variantId,
            new UpdateProductVariantData(
                $data['name'], $data['sku'] ?? null,
                Money::fromMinorUnits((int) $data['price']['amountMinor'], $data['price']['currency']),
                (int) $data['quantity'], $data['quantityChangeReason'] ?? null,
                isset($data['compareAtPriceMinor']) ? (int) $data['compareAtPriceMinor'] : null,
            ),
        );
        return new ProductDraftResource($product);
    }

    public function destroy(string $storeId, string $productId, string $variantId, OwnAccountRequest $request, ArchiveProductVariantCommand $command): ProductDraftResource
    {
        return new ProductDraftResource($command->archiveProductVariant(
            $request->authenticatedUser(), $storeId, $productId, $variantId,
        ));
    }
}

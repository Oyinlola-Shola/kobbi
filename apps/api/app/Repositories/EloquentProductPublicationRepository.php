<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Enums\ProductStatus;
use App\Enums\MediaFileStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\ProductVariantStatus;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\ProductPublicationRepositoryInterface;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EloquentProductPublicationRepository implements ProductPublicationRepositoryInterface
{
    public function changeProductStatus(User $user, string $storeId, string $productId, ProductStatus $nextStatus): Product
    {
        return DB::transaction(function () use ($user, $storeId, $productId, $nextStatus): Product {
            Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($productId)->where('store_id', $storeId)->lockForUpdate()->firstOrFail();
            if ($product->status === $nextStatus) {
                return $product->load($this->productRelations());
            }
            if ($product->status === ProductStatus::Archived) {
                throw ValidationException::withMessages(['status' => ValidationErrorMessage::ARCHIVED_PRODUCTS_CANNOT_BE_CHANGED]);
            }
            if ($nextStatus === ProductStatus::Published) {
                $this->validatePublishableProduct($product);
            }
            if ($nextStatus === ProductStatus::Draft && $product->status !== ProductStatus::Published) {
                throw ValidationException::withMessages(['status' => ValidationErrorMessage::ONLY_PUBLISHED_PRODUCTS_CAN_BE_UNPUBLISHED]);
            }
            $product->forceFill([
                'status' => $nextStatus,
                'published_at' => $nextStatus === ProductStatus::Published ? now() : $product->published_at,
                'archived_at' => $nextStatus === ProductStatus::Archived ? now() : null,
            ])->save();
            return $product->refresh()->load($this->productRelations());
        });
    }

    private function validatePublishableProduct(Product $product): void
    {
        if ($product->status !== ProductStatus::Draft) {
            throw ValidationException::withMessages(['status' => ValidationErrorMessage::ONLY_DRAFT_PRODUCTS_CAN_BE_PUBLISHED]);
        }
        $variants = ProductVariant::query()->where('store_id', $product->store_id)
            ->where('product_id', $product->id)->where('status', ProductVariantStatus::Active->value)->get();
        if ($variants->isEmpty()) {
            throw ValidationException::withMessages(['variants' => ValidationErrorMessage::A_PRODUCT_REQUIRES_AT_LEAST_ONE_ACTIVE_VARIANT]);
        }
        if ($variants->pluck('currency')->unique()->count() !== 1) {
            throw ValidationException::withMessages(['variants' => ValidationErrorMessage::EVERY_ACTIVE_VARIANT_MUST_USE_THE_SAME_CURRENCY]);
        }
        $inventoryCount = InventoryItem::query()->where('store_id', $product->store_id)
            ->whereIn('product_variant_id', $variants->modelKeys())->count();
        if ($inventoryCount !== $variants->count()) {
            throw ValidationException::withMessages(['inventory' => ValidationErrorMessage::EVERY_ACTIVE_VARIANT_REQUIRES_AN_INVENTORY_RECORD]);
        }
        $images = ProductImage::query()->where('store_id', $product->store_id)
            ->where('product_id', $product->id)->with('mediaFile')->lockForUpdate()->get();
        if ($images->isEmpty() || $images->contains(fn (ProductImage $image): bool => $image->mediaFile === null
            || $image->mediaFile->visibility !== MediaVisibility::Public
            || $image->mediaFile->purpose !== MediaPurpose::ProductImage->value
            || $image->mediaFile->status !== MediaFileStatus::Uploaded)) {
            throw ValidationException::withMessages(['images' => ValidationErrorMessage::A_PRODUCT_REQUIRES_A_VERIFIED_PUBLIC_IMAGE]);
        }
    }

    private function productRelations(): array
    {
        return ['variants.inventoryItem', 'images.mediaFile', 'attributeValues.attribute'];
    }
}

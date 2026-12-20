<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Constants\InventoryConstants;
use App\Enums\ProductStatus;
use App\Enums\ProductVariantStatus;
use App\Enums\MediaPurpose;
use App\Enums\MediaVisibility;
use App\Enums\MediaOwnerType;
use App\Enums\StockMovementType;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\ProductRepositoryInterface;
use App\Interfaces\MediaFileRepositoryInterface;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\ProductSlugRedirect;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use App\Services\Products\Dtos\CreateProductDraftData;
use App\Services\Products\Dtos\UpdateProductDraftData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function __construct(private MediaFileRepositoryInterface $mediaFileRepository)
    {
    }

    public function createStoreDraft(User $user, string $storeId, CreateProductDraftData $data): Product
    {
        $this->validateInitialQuantity($data->quantity);
        return DB::transaction(function () use ($user, $storeId, $data): Product {
            $store = Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $this->validateReferences($storeId, $data);
            $product = Product::query()->create([
                'store_id' => $store->id, 'category_id' => $data->categoryId, 'brand_id' => $data->brandId,
                'name' => $data->name, 'slug' => $this->uniqueSlug($store->id, $data->name),
                'description' => $data->description, 'status' => ProductStatus::Draft,
            ]);
            $variant = ProductVariant::query()->create([
                'store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default',
                'price_minor' => $data->price->amountInMinorUnits, 'currency' => $data->price->currencyCode,
                'is_default' => true, 'status' => ProductVariantStatus::Active,
            ]);
            $inventory = InventoryItem::query()->create([
                'store_id' => $store->id, 'product_variant_id' => $variant->id,
                'quantity_on_hand' => $data->quantity, 'quantity_reserved' => 0,
            ]);
            if ($data->quantity > 0) {
                StockMovement::query()->create([
                    'store_id' => $store->id, 'inventory_item_id' => $inventory->id, 'user_id' => $user->id,
                    'movement_type' => StockMovementType::Initial, 'quantity_change' => $data->quantity,
                    'reason' => 'Initial product quantity', 'created_at' => now(),
                ]);
            }
            foreach ($data->photoMediaFileIds as $order => $mediaFileId) {
                ProductImage::query()->create([
                    'store_id' => $store->id, 'product_id' => $product->id,
                    'media_file_id' => $mediaFileId, 'sort_order' => $order,
                ]);
            }
            $this->replaceAttributeValues($storeId, $product->id, $data->attributes);
            return $product->load(['variants.inventoryItem', 'images.mediaFile', 'attributeValues.attribute']);
        });
    }

    public function listStoreDrafts(User $user, string $storeId): Collection
    {
        Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
            ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
            ->where('status', StoreMemberStatus::Active->value))->firstOrFail();
        return Product::query()->where('store_id', $storeId)->where('status', ProductStatus::Draft)
            ->with(['variants.inventoryItem', 'images.mediaFile', 'attributeValues.attribute'])->latest()->get();
    }


    public function updateStoreDraft(User $user, string $storeId, string $productId, UpdateProductDraftData $data): Product
    {
        $this->validateInitialQuantity($data->quantity);
        return DB::transaction(function () use ($user, $storeId, $productId, $data): Product {
            Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($productId)->where('store_id', $storeId)
                ->where('status', ProductStatus::Draft)->lockForUpdate()->firstOrFail();
            $variant = $product->variants()->where('is_default', true)->firstOrFail();
            $inventory = InventoryItem::query()->where('store_id', $storeId)
                ->where('product_variant_id', $variant->id)->lockForUpdate()->firstOrFail();
            $hasCurrencyConflict = ProductVariant::query()->where('store_id', $storeId)
                ->where('product_id', $product->id)->where('status', ProductVariantStatus::Active->value)
                ->where('id', '!=', $variant->id)
                ->where('currency', '!=', $data->price->currencyCode)->exists();
            if ($hasCurrencyConflict) {
                throw ValidationException::withMessages(['price.currency' => ValidationErrorMessage::ALL_ACTIVE_VARIANTS_MUST_USE_THE_SAME_CURRENCY]);
            }
            if ($data->photoMediaFileIds !== null) {
                $this->validateImageReferences($storeId, $data->photoMediaFileIds);
                ProductImage::query()->where('store_id', $storeId)->where('product_id', $product->id)->delete();
                foreach ($data->photoMediaFileIds as $order => $mediaFileId) {
                    ProductImage::query()->create([
                        'store_id' => $storeId, 'product_id' => $product->id,
                        'media_file_id' => $mediaFileId, 'sort_order' => $order,
                    ]);
                }
            }
            if ($data->attributes !== null) {
                $this->replaceAttributeValues($storeId, $product->id, $data->attributes);
            }
            $referenceChanges = $this->validateProductReferenceChanges($data);
            $newSlug = $this->uniqueSlug($storeId, $data->name, $product->id);
            if ($newSlug !== $product->slug) {
                ProductSlugRedirect::query()->create([
                    'store_id' => $storeId, 'product_id' => $product->id,
                    'old_slug' => $product->slug, 'new_slug' => $newSlug, 'created_at' => now(),
                ]);
            }
            $product->forceFill([
                'name' => $data->name, 'description' => $data->description, 'slug' => $newSlug,
                ...$referenceChanges,
            ])->save();
            $variant->forceFill(['price_minor' => $data->price->amountInMinorUnits, 'currency' => $data->price->currencyCode, 'compare_at_price_minor' => $variant->compare_at_price_minor > $data->price->amountInMinorUnits ? $variant->compare_at_price_minor : null])->save();
            $difference = $data->quantity - $inventory->quantity_on_hand;
            if ($difference !== 0) {
                if ($data->quantity < $inventory->quantity_reserved) {
                    throw ValidationException::withMessages(['quantity' => ValidationErrorMessage::AVAILABLE_STOCK_CANNOT_BE_LOWER_THAN_RESERVED_STOCK]);
                }
                $reasonLength = mb_strlen(trim((string) $data->quantityChangeReason));
                if ($reasonLength < AuditConstants::MINIMUM_REASON_LENGTH
                    || $reasonLength > AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH) {
                    throw ValidationException::withMessages(['quantityChangeReason' => ValidationErrorMessage::INVENTORY_ADJUSTMENT_REASON_REQUIRED]);
                }
                $inventory->forceFill(['quantity_on_hand' => $data->quantity])->save();
                StockMovement::query()->create([
                    'store_id' => $storeId, 'inventory_item_id' => $inventory->id, 'user_id' => $user->id,
                    'movement_type' => StockMovementType::Adjustment, 'quantity_change' => $difference,
                    'reason' => trim($data->quantityChangeReason), 'created_at' => now(),
                ]);
            }
            return $product->refresh()->load(['variants.inventoryItem', 'images.mediaFile', 'attributeValues.attribute']);
        });
    }


    private function validateReferences(string $storeId, CreateProductDraftData $data): void
    {
        if ($data->categoryId !== null && Category::query()->whereKey($data->categoryId)->where('is_active', true)
            ->lockForUpdate()->first() === null) {
            throw ValidationException::withMessages(['categoryId' => ValidationErrorMessage::THE_SELECTED_CATEGORY_IS_UNAVAILABLE]);
        }
        if ($data->brandId !== null && Brand::query()->whereKey($data->brandId)->where('is_active', true)
            ->lockForUpdate()->first() === null) {
            throw ValidationException::withMessages(['brandId' => ValidationErrorMessage::THE_SELECTED_BRAND_IS_UNAVAILABLE]);
        }
        if ($data->photoMediaFileIds === []) {
            throw ValidationException::withMessages(['photoMediaFileIds' => ValidationErrorMessage::ADD_AT_LEAST_ONE_VERIFIED_PRODUCT_IMAGE]);
        }
        $this->validateImageReferences($storeId, $data->photoMediaFileIds);
        $this->validateAttributeValues($data->attributes);
    }

    private function validateInitialQuantity(int $quantity): void
    {
        if ($quantity < 0 || $quantity > InventoryConstants::MAXIMUM_ON_HAND_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => ValidationErrorMessage::THE_REQUESTED_STOCK_QUANTITY_IS_OUTSIDE_THE_ALLOWED_RANGE]);
        }
    }

    private function replaceAttributeValues(string $storeId, string $productId, array $attributes): void
    {
        $this->validateAttributeValues($attributes);
        ProductAttributeValue::query()->where('store_id', $storeId)->where('product_id', $productId)->delete();
        foreach ($attributes as $attribute) {
            ProductAttributeValue::query()->create([
                'store_id' => $storeId, 'product_id' => $productId,
                'attribute_id' => $attribute['attributeId'], 'value' => trim($attribute['value']),
            ]);
        }
    }

    private function validateAttributeValues(array $attributes): void
    {
        $attributeIds = array_column($attributes, 'attributeId');
        if (count($attributeIds) !== count(array_unique($attributeIds))
            || ProductAttribute::query()->whereIn('id', $attributeIds)->where('is_active', true)
                ->lockForUpdate()->get()->count() !== count($attributeIds)) {
            throw ValidationException::withMessages(['attributes' => ValidationErrorMessage::EACH_PRODUCT_ATTRIBUTE_MUST_BE_DEFINED_ONCE_IN_THE_CATALOGUE]);
        }
    }

    private function validateProductReferenceChanges(UpdateProductDraftData $data): array
    {
        $changes = [];
        if ($data->categoryIdProvided) {
            if ($data->categoryId !== null && Category::query()->whereKey($data->categoryId)->where('is_active', true)
                ->lockForUpdate()->first() === null) {
                throw ValidationException::withMessages(['categoryId' => ValidationErrorMessage::THE_SELECTED_CATEGORY_IS_UNAVAILABLE]);
            }
            $changes['category_id'] = $data->categoryId;
        }
        if ($data->brandIdProvided) {
            if ($data->brandId !== null && Brand::query()->whereKey($data->brandId)->where('is_active', true)
                ->lockForUpdate()->first() === null) {
                throw ValidationException::withMessages(['brandId' => ValidationErrorMessage::THE_SELECTED_BRAND_IS_UNAVAILABLE]);
            }
            $changes['brand_id'] = $data->brandId;
        }
        return $changes;
    }

    private function validateImageReferences(string $storeId, array $photoMediaFileIds): void
    {
        $validImageCount = $this->mediaFileRepository->findAttachableMediaFiles(
            MediaOwnerType::Store, $storeId, $photoMediaFileIds, MediaPurpose::ProductImage, MediaVisibility::Public,
        )->count();
        if ($validImageCount !== count(array_unique($photoMediaFileIds))) {
            throw ValidationException::withMessages(['photoMediaFileIds' => ValidationErrorMessage::ONE_OR_MORE_PRODUCT_IMAGES_ARE_UNAVAILABLE]);
        }
    }
    private function uniqueSlug(string $storeId, string $name, ?string $exceptProductId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        for ($suffix = 2; Product::query()->where('store_id', $storeId)->where('slug', $slug)
            ->when($exceptProductId !== null, fn ($query) => $query->where('id', '!=', $exceptProductId))->exists()
            || ProductSlugRedirect::query()->where('store_id', $storeId)->where('old_slug', $slug)->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }
        return $slug;
    }
}

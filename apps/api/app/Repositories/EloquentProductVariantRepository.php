<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Constants\InventoryConstants;
use App\Enums\ProductStatus;
use App\Enums\ProductVariantStatus;
use App\Enums\StockMovementType;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\ProductVariantRepositoryInterface;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use App\Services\ProductVariants\Dtos\CreateProductVariantData;
use App\Services\ProductVariants\Dtos\UpdateProductVariantData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EloquentProductVariantRepository implements ProductVariantRepositoryInterface
{
    public function addDraftProductVariant(User $user, string $storeId, string $productId, CreateProductVariantData $data): Product
    {
        $this->validateQuantity($data->quantity);
        return DB::transaction(function () use ($user, $storeId, $productId, $data): Product {
            Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($productId)->where('store_id', $storeId)
                ->where('status', ProductStatus::Draft)->lockForUpdate()->firstOrFail();
            $defaultVariant = ProductVariant::query()->where('store_id', $storeId)
                ->where('product_id', $product->id)->where('is_default', true)->firstOrFail();
            if ($data->price->currencyCode !== $defaultVariant->currency) {
                throw ValidationException::withMessages(['price.currency' => ValidationErrorMessage::PRODUCT_VARIANT_CURRENCY_MISMATCH]);
            }
            if ($data->sku !== null && ProductVariant::query()->where('store_id', $storeId)->where('sku', $data->sku)->exists()) {
                throw ValidationException::withMessages(['sku' => ValidationErrorMessage::PRODUCT_SKU_ALREADY_IN_USE]);
            }
            $variant = ProductVariant::query()->create([
                'store_id' => $storeId, 'product_id' => $product->id, 'name' => $data->name,
                'sku' => $data->sku, 'price_minor' => $data->price->amountInMinorUnits,
                'compare_at_price_minor' => $data->compareAtPriceMinor,
                'currency' => $data->price->currencyCode, 'is_default' => false, 'status' => ProductVariantStatus::Active,
            ]);
            $inventory = InventoryItem::query()->create([
                'store_id' => $storeId, 'product_variant_id' => $variant->id,
                'quantity_on_hand' => $data->quantity, 'quantity_reserved' => 0,
            ]);
            if ($data->quantity > 0) {
                StockMovement::query()->create([
                    'store_id' => $storeId, 'inventory_item_id' => $inventory->id, 'user_id' => $user->id,
                    'movement_type' => StockMovementType::Initial, 'quantity_change' => $data->quantity,
                    'reason' => 'Initial variant quantity', 'created_at' => now(),
                ]);
            }
            return $product->refresh()->load(['variants.inventoryItem', 'images.mediaFile']);
        });
    }

    public function updateDraftProductVariant(User $user, string $storeId, string $productId, string $variantId, UpdateProductVariantData $data): Product
    {
        $this->validateQuantity($data->quantity);
        return DB::transaction(function () use ($user, $storeId, $productId, $variantId, $data): Product {
            $product = $this->lockOwnedDraftProduct($user, $storeId, $productId);
            $variant = ProductVariant::query()->whereKey($variantId)->where('store_id', $storeId)
                ->where('product_id', $product->id)->where('status', ProductVariantStatus::Active->value)
                ->lockForUpdate()->firstOrFail();
            $defaultVariant = ProductVariant::query()->where('product_id', $product->id)->where('is_default', true)->firstOrFail();
            if ($data->price->currencyCode !== $defaultVariant->currency) {
                throw ValidationException::withMessages(['price.currency' => ValidationErrorMessage::PRODUCT_VARIANT_CURRENCY_MISMATCH]);
            }
            if ($data->sku !== null && ProductVariant::query()->where('store_id', $storeId)->where('sku', $data->sku)
                ->where('id', '!=', $variant->id)->exists()) {
                throw ValidationException::withMessages(['sku' => ValidationErrorMessage::PRODUCT_SKU_ALREADY_IN_USE]);
            }
            $inventory = InventoryItem::query()->where('store_id', $storeId)
                ->where('product_variant_id', $variant->id)->lockForUpdate()->firstOrFail();
            $quantityChange = $data->quantity - $inventory->quantity_on_hand;
            if ($data->quantity < $inventory->quantity_reserved) {
                throw ValidationException::withMessages(['quantity' => ValidationErrorMessage::AVAILABLE_STOCK_MUST_INCLUDE_RESERVED_UNITS_AND_REMAIN_BELOW_LIMIT]);
            }
            $reasonLength = mb_strlen(trim((string) $data->quantityChangeReason));
            if ($quantityChange !== 0 && ($reasonLength < AuditConstants::MINIMUM_REASON_LENGTH
                || $reasonLength > AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH)) {
                throw ValidationException::withMessages(['quantityChangeReason' => ValidationErrorMessage::INVENTORY_ADJUSTMENT_REASON_REQUIRED]);
            }
            $variant->forceFill([
                'name' => $data->name, 'sku' => $data->sku,
                'price_minor' => $data->price->amountInMinorUnits, 'currency' => $data->price->currencyCode,
                'compare_at_price_minor' => $data->compareAtPriceMinor,
            ])->save();
            if ($quantityChange !== 0) {
                $inventory->forceFill(['quantity_on_hand' => $data->quantity])->save();
                StockMovement::query()->create([
                    'store_id' => $storeId, 'inventory_item_id' => $inventory->id, 'user_id' => $user->id,
                    'movement_type' => StockMovementType::Adjustment, 'quantity_change' => $quantityChange,
                    'reason' => trim((string) $data->quantityChangeReason), 'created_at' => now(),
                ]);
            }
            return $product->refresh()->load(['variants.inventoryItem', 'images.mediaFile']);
        });
    }

    public function archiveDraftProductVariant(User $user, string $storeId, string $productId, string $variantId): Product
    {
        return DB::transaction(function () use ($user, $storeId, $productId, $variantId): Product {
            $product = $this->lockOwnedDraftProduct($user, $storeId, $productId);
            $variant = ProductVariant::query()->whereKey($variantId)->where('store_id', $storeId)
                ->where('product_id', $product->id)->where('status', ProductVariantStatus::Active->value)
                ->lockForUpdate()->firstOrFail();
            if ($variant->is_default) {
                throw ValidationException::withMessages(['variantId' => ValidationErrorMessage::THE_DEFAULT_VARIANT_CANNOT_BE_ARCHIVED]);
            }
            $inventory = InventoryItem::query()->where('store_id', $storeId)
                ->where('product_variant_id', $variant->id)->lockForUpdate()->firstOrFail();
            if ($inventory->quantity_reserved > 0) {
                throw ValidationException::withMessages(['variantId' => ValidationErrorMessage::A_VARIANT_WITH_RESERVED_STOCK_CANNOT_BE_ARCHIVED]);
            }
            $variant->forceFill(['status' => ProductVariantStatus::Archived])->save();
            return $product->refresh()->load(['variants.inventoryItem', 'images.mediaFile']);
        });
    }

    private function lockOwnedDraftProduct(User $user, string $storeId, string $productId): Product
    {
        Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
            ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
            ->where('status', StoreMemberStatus::Active->value))
            ->lockForUpdate()->firstOrFail();
        return Product::query()->whereKey($productId)->where('store_id', $storeId)
            ->where('status', ProductStatus::Draft)->lockForUpdate()->firstOrFail();
    }

    private function validateQuantity(int $quantity): void
    {
        if ($quantity < 0 || $quantity > InventoryConstants::MAXIMUM_ON_HAND_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => ValidationErrorMessage::THE_REQUESTED_STOCK_QUANTITY_IS_OUTSIDE_THE_ALLOWED_RANGE]);
        }
    }
}

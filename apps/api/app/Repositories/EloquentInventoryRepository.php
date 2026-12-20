<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Errors\ValidationErrorMessage;
use App\Constants\AuditConstants;
use App\Constants\InventoryConstants;
use App\Constants\PaginationLimits;
use App\Enums\StockReservationStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductVariantStatus;
use App\Enums\StockMovementType;
use App\Enums\StoreMemberRole;
use App\Enums\StoreMemberStatus;
use App\Interfaces\InventoryRepositoryInterface;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

final class EloquentInventoryRepository implements InventoryRepositoryInterface
{
    public function listStoreInventory(User $user, string $storeId, int $perPage): CursorPaginator
    {
        $storeExists = Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
            ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
            ->where('status', StoreMemberStatus::Active->value))->exists();
        if (! $storeExists) {
            throw (new ModelNotFoundException())->setModel(Store::class, [$storeId]);
        }
        return InventoryItem::query()->where('store_id', $storeId)->with('variant.product')
            ->orderBy('created_at')->orderBy('id')
            ->cursorPaginate(min(PaginationLimits::MAXIMUM_PER_PAGE, max(PaginationLimits::MINIMUM_PER_PAGE, $perPage)));
    }

    public function adjustStoreInventory(User $user, string $storeId, string $variantId, int $quantityChange, string $reason): InventoryItem
    {
        if ($quantityChange === 0 || abs($quantityChange) > InventoryConstants::MAXIMUM_ON_HAND_QUANTITY
            || mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH
            || mb_strlen(trim($reason)) > AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH) {
            throw ValidationException::withMessages(['adjustment' => ValidationErrorMessage::A_NON_ZERO_QUANTITY_CHANGE_AND_A_REASON_ARE_REQUIRED]);
        }

        return DB::transaction(function () use ($user, $storeId, $variantId, $quantityChange, $reason): InventoryItem {
            Store::query()->whereKey($storeId)->whereHas('memberships', fn ($query) => $query
                ->where('user_id', $user->id)->where('role', StoreMemberRole::Owner->value)
                ->where('status', StoreMemberStatus::Active->value))
                ->lockForUpdate()->firstOrFail();
            $inventory = InventoryItem::query()->where('store_id', $storeId)
                ->where('product_variant_id', $variantId)->whereHas('variant', fn ($variantQuery) => $variantQuery
                    ->where('status', ProductVariantStatus::Active->value)
                    ->whereHas('product', fn ($productQuery) => $productQuery->where('status', '!=', ProductStatus::Archived->value)))
                ->lockForUpdate()->firstOrFail();
            $nextQuantity = $inventory->quantity_on_hand + $quantityChange;
            if ($nextQuantity < $inventory->quantity_reserved || $nextQuantity > InventoryConstants::MAXIMUM_ON_HAND_QUANTITY) {
                throw ValidationException::withMessages(['quantityChange' => ValidationErrorMessage::THE_ADJUSTMENT_WOULD_EXCEED_ALLOWED_STOCK_LEVELS]);
            }
            $inventory->forceFill(['quantity_on_hand' => $nextQuantity])->save();
            StockMovement::query()->create([
                'store_id' => $storeId, 'inventory_item_id' => $inventory->id, 'user_id' => $user->id,
                'movement_type' => StockMovementType::Adjustment, 'quantity_change' => $quantityChange,
                'reason' => trim($reason), 'created_at' => now(),
            ]);
            return $inventory->refresh();
        });
    }

    public function reserveVariantStock(string $storeId, string $variantId, string $reservationKey, int $quantity, string $expiresAt): StockReservation
    {
        return DB::transaction(function () use ($storeId, $variantId, $reservationKey, $quantity, $expiresAt): StockReservation {
            Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
            $existing = StockReservation::query()->where('store_id', $storeId)->where('reservation_key', $reservationKey)->lockForUpdate()->first();
            if ($existing !== null) {
                $existing->loadMissing('inventoryItem');
                if ($existing->inventoryItem->product_variant_id !== $variantId || $existing->quantity !== $quantity) {
                    throw ValidationException::withMessages(['reservationKey' => ValidationErrorMessage::THE_RESERVATION_KEY_WAS_ALREADY_USED_WITH_DIFFERENT_STOCK]);
                }
                return $existing;
            }
            if ($quantity < 1 || now()->greaterThanOrEqualTo($expiresAt)) {
                throw ValidationException::withMessages(['quantity' => ValidationErrorMessage::THE_STOCK_RESERVATION_REQUEST_IS_INVALID]);
            }
            $inventory = InventoryItem::query()->where('store_id', $storeId)->where('product_variant_id', $variantId)
                ->whereHas('variant', fn ($variantQuery) => $variantQuery->where('status', ProductVariantStatus::Active->value)
                    ->whereHas('product', fn ($productQuery) => $productQuery->where('status', ProductStatus::Published)))
                ->lockForUpdate()->firstOrFail();
            if ($inventory->quantity_on_hand - $inventory->quantity_reserved < $quantity) {
                throw ValidationException::withMessages(['quantity' => ValidationErrorMessage::THERE_IS_NOT_ENOUGH_AVAILABLE_STOCK]);
            }
            $inventory->increment('quantity_reserved', $quantity);
            return StockReservation::query()->create([
                'store_id' => $storeId, 'inventory_item_id' => $inventory->id,
                'reservation_key' => $reservationKey, 'quantity' => $quantity,
                'status' => StockReservationStatus::Reserved, 'expires_at' => $expiresAt,
            ]);
        });
    }

    public function resolveStockReservation(User $actor, string $storeId, string $reservationKey, StockReservationStatus $resolution, string $reason): StockReservation
    {
        if (! in_array($resolution, [StockReservationStatus::Consumed, StockReservationStatus::Released], true)) {
            throw ValidationException::withMessages(['resolution' => ValidationErrorMessage::THE_REQUESTED_STOCK_RESOLUTION_IS_UNSUPPORTED]);
        }
        if ($resolution === StockReservationStatus::Consumed && (mb_strlen(trim($reason)) < AuditConstants::MINIMUM_REASON_LENGTH
            || mb_strlen(trim($reason)) > AuditConstants::MAXIMUM_STOCK_ADJUSTMENT_REASON_LENGTH)) {
            throw ValidationException::withMessages(['reason' => ValidationErrorMessage::PROVIDE_A_REASON_FOR_CONSUMING_RESERVED_STOCK]);
        }
        return DB::transaction(function () use ($actor, $storeId, $reservationKey, $resolution, $reason): StockReservation {
            $reservation = StockReservation::query()->where('store_id', $storeId)
                ->where('reservation_key', $reservationKey)->lockForUpdate()->firstOrFail();
            if ($reservation->status !== StockReservationStatus::Reserved) {
                if ($reservation->status === $resolution) {
                    return $reservation;
                }
                throw ValidationException::withMessages(['reservationKey' => ValidationErrorMessage::THE_STOCK_RESERVATION_IS_ALREADY_RESOLVED]);
            }
            if ($reservation->expires_at->isPast()) {
                throw ValidationException::withMessages(['reservationKey' => ValidationErrorMessage::THE_STOCK_RESERVATION_HAS_EXPIRED]);
            }
            $inventory = InventoryItem::query()->where('store_id', $storeId)
                ->whereKey($reservation->inventory_item_id)->lockForUpdate()->firstOrFail();
            $inventory->decrement('quantity_reserved', $reservation->quantity);
            if ($resolution === StockReservationStatus::Consumed) {
                $inventory->decrement('quantity_on_hand', $reservation->quantity);
                StockMovement::query()->create([
                    'store_id' => $storeId, 'inventory_item_id' => $inventory->id, 'user_id' => $actor->id,
                    'movement_type' => StockMovementType::Consumed, 'quantity_change' => -$reservation->quantity,
                    'reason' => $reason, 'reference' => $reservationKey, 'created_at' => now(),
                ]);
            }
            $reservation->forceFill(['status' => $resolution, 'resolved_at' => now()])->save();
            return $reservation->refresh();
        });
    }

    public function expireStockReservations(int $limit): int
    {
        return DB::transaction(function () use ($limit): int {
            $reservations = StockReservation::query()->where('status', StockReservationStatus::Reserved)
                ->where('expires_at', '<=', now())->orderBy('expires_at')->limit($limit)
                ->lock('for update skip locked')->get();
            foreach ($reservations as $reservation) {
                $inventory = InventoryItem::query()->where('store_id', $reservation->store_id)
                    ->whereKey($reservation->inventory_item_id)->lockForUpdate()->first();
                if ($inventory !== null) {
                    $inventory->decrement('quantity_reserved', $reservation->quantity);
                }
                $reservation->forceFill(['status' => StockReservationStatus::Expired, 'resolved_at' => now()])->save();
            }
            return $reservations->count();
        });
    }
}

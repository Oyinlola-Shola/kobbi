# Inventory service

## Responsibility

Stock levels per product variant, stock reservations during checkout, and availability for discovery. Every change writes a StockMovements record.

## Data ownership

`inventory_items`

## Implemented routes

- `GET /api/v1/stores/{storeId}/inventory` lists private stock.
- `POST /api/v1/stores/{storeId}/inventory/{variantId}/adjustments` accepts a signed quantity delta and reason.

Both require `inventory.manage`. Adjustments lock the inventory row, preserve reserved stock, and insert a movement in the same transaction. New products receive a default variant with zero stock. The read-only `GET /api/v1/stores/{storeId}/stock-movements` route lists paginated history behind the same permission. Checkout reservations remain pending.

## Commands

- `adjustInventoryQuantity`
- `reserveStockForOrder`
- `releaseStockReservation`
- `commitReservedStockForPaidOrder`

## Queries

- `getVariantAvailability`
- `getStoreInventory`

## Dependencies

ProductVariants and StockMovements.

## Events

- `StockLevelChanged`
- `VariantOutOfStock`

## Authorization boundaries

Adjustments need `inventory.manage`. Reservation commands are called only by Checkouts and Orders. Exact quantities are private; the public only sees an in-stock flag.

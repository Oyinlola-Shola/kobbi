# Inventory service

## Responsibility

Stock levels per product variant, stock reservations during checkout, and availability for discovery. Every change writes a StockMovements record.

## Data ownership

`inventory_items`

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

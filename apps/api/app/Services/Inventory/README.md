# Inventory service

## Responsibility

Stock levels per product variant, stock reservations during checkout, and availability for discovery. Every quantity change writes an append-only `stock_movements` record with the actor and reason. The first catalogue migration creates inventory and reservation tables with PostgreSQL quantity constraints; reservation commands lock store and inventory rows, use stable idempotency keys, consume stock only for the paid-order command, and expire reservations through the scheduler.

Quantity limits live in `App\Constants\InventoryConstants`; minimum audit-reason length lives in `App\Constants\AuditConstants`. Product and variant statuses, stock movement types, and reservation lifecycle values use shared enums.

## Data ownership

`inventory_items`

## Commands

- `adjustInventoryQuantity`
- `adjustStoreInventory` applies an owner-scoped quantity delta under a row lock, rejects stock below reservations or above the supported limit, and appends a reasoned movement.
- `reserveStockForOrder`
- `releaseStockReservation`
- `commitReservedStockForPaidOrder`

## Queries

- `listStoreInventory` returns cursor-paginated exact stock quantities only to the active store owner. Public catalogue responses expose no exact quantity.
- `getVariantAvailability` supplies availability to authorized checkout orchestration.

## Dependencies

ProductVariants and StockMovements.

## Events

- `StockLevelChanged`
- `VariantOutOfStock`

## Authorization boundaries

The current HTTP adjustment route is owner-only and store-scoped; role-based `inventory.manage` permissions remain part of the StoreMembers foundation. Reservation commands accept only active variants of published products. Checkout and order HTTP workflows are not registered yet; the reservation commands are covered by service tests. Inventory rows are locked while availability is checked and reserved quantity is changed; resolution and scheduled expiry lock reservations before inventory so competing consumers cannot decrement the same units twice. Exact quantities are private; the public only sees an in-stock flag.

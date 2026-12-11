# Orders service

## Responsibility

Orders that belong to exactly one store, their status history, and the buyer and store order views. Order items keep immutable snapshots of names, variants, and prices.

## Data ownership

`orders`, `order_status_histories`

## Commands

- `createOrderForSingleStore` (called by Checkouts)
- `acceptStoreOrder`
- `rejectStoreOrder`
- `cancelUnpaidOrder`
- `markOrderPaid` (called by Payments after verification)

## Queries

- `getOrder` (buyer)
- `getBuyerOrders`
- `getStoreOrder`
- `getStoreOrders`

## Dependencies

OrderItems, Stores, Users.

## Events

- `OrderCreated`
- `OrderPaid`
- `OrderAccepted`
- `OrderCancelled`

## Authorization boundaries

Buyers see only their own orders. Store views need `orders.view` or `orders.manage` in the order's store. Orders are loaded by `(storeId, orderId)` for store access.

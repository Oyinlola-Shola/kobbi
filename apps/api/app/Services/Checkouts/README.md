# Checkouts service

## Responsibility

Single-store checkout orchestration. Turns one store cart into one order. This service enforces **one store per checkout** on the backend. Diagram: `docs/diagrams/single-store-checkout.mmd`.

## Data ownership

None. It orchestrates Carts, Inventory, Discounts, Shipping, Orders, and Payments inside one database transaction.

## Commands

- `checkoutStoreCart` (requires Idempotency-Key)

## Queries

- `getCheckoutSummary` (recalculated prices without creating an order)

## Dependencies

Carts, Inventory, Discounts, Coupons, Shipping, Orders, OrderItems, Payments.

## Events

- `CheckoutCompleted`

## Authorization boundaries

Buyer must own the cart. Rejects with `MIXED_STORE_CHECKOUT_REJECTED` if any item's product store differs from the cart store. Ignores client prices; recalculates prices, discounts, stock, and delivery.

# OrderReceipts service

## Responsibility

Buyer confirmation of received goods, the documented fallback auto-confirmation policy, and escrow release eligibility signals.

## Data ownership

`order_receipts`

## Commands

- `confirmOrderReceipt` (buyer)
- `autoConfirmOrderReceiptsPastFallbackWindow` (scheduled; only when enabled)
- `recordAdministrativeReceiptDecision`

## Queries

- `getOrderReceipt`
- `getOrdersAwaitingReceiptConfirmation`

## Dependencies

Orders, Deliveries, Disputes, Escrow, `EscrowConfiguration`.

## Events

- `OrderReceiptConfirmed`

## Authorization boundaries

Only the buyer of the order can confirm receipt. BACHs escrow remains held until receipt is confirmed and the release checks pass. No automatic receipt confirmation is implemented.

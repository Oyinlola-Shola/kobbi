# Escrow and settlement

## Implementation status

This document describes the target financial architecture. Ledger persistence,
wallet balances, escrow release, settlement and withdrawal HTTP workflows
are not implemented. BACHs adapters alone do not authorize money movement.
See the [API inventory](../api/backend-api-inventory.md).


Diagrams: [wallet-escrow-settlement.md](../diagrams/wallet-escrow-settlement.md), [order-fulfilment.md](../diagrams/order-fulfilment.md)

## Flow

With BACHs Connect direct charges, the buyer's money sits in the **store's own BACHs balance** from the moment it settles. Escrow is enforced by Kobbi's control of that balance: the store's payout schedule is `manual`, its dashboard cannot withdraw, and only Kobbi creates payouts. "Locked" and "withdrawable" are Kobbi ledger states over the same BACHs balance.

| Step | Kobbi | BACHs |
| --- | --- | --- |
| 1 | A buyer checks out one store's cart. One order is created for that store. | — |
| 2 | Kobbi initializes payment with its commission as `platform_fee`. | `POST /v1/checkout-sessions` with `X-Account-Id` = store (direct charge) |
| 3 | Kobbi verifies and reconciles the payment. | `checkout.completed` (from the store account), then `GET /v1/payments/{charge_id}` as the store |
| 4 | The ledger posts the store's net proceeds to **locked**, and `escrow_records` is created with status `held`. | The charge settles into the store's balance; the commission settles into Kobbi's balance |
| 5 | Once settled, Kobbi records the processing fee and, if Kobbi's balance paid it (`fee_paid_by: platform`), recovers it from the store. | `GET /v1/payments/{charge_id}` (`fees`, `fee_paid_by`), then `POST /v1/transfers` as the store with `destination: "self"` |
| 6 | The seller accepts, prepares, and dispatches. A delivery is recorded. | — |
| 7 | The buyer confirms receipt (`OrderReceipts`), or the fallback policy applies. | — |
| 8 | If the order is eligible, `releaseEscrowFundsAfterBuyerConfirmsReceipt` moves the net proceeds from locked to **withdrawable**. | No money moves: it is already in the store's balance |
| 9 | The seller requests a withdrawal from the withdrawable balance only. | — |
| 10 | Kobbi creates the payout and reconciles it. | `POST /v1/payouts` with `X-Account-Id` = store; `payout.paid` or `payout.failed` |

Net proceeds = amount paid − Kobbi commission − BACHs processing fee. Release waits until step 5 is complete, so the withdrawable amount is final.

## Release eligibility

`isEscrowReleaseEligible(order)` is true only when **all** of these hold:

- The order status is `receipt_confirmed` or `receipt_auto_confirmed`.
- There is no open dispute on the order.
- There is no fraud or risk hold on the order or store.
- The configured minimum hold period after delivery has passed (`ESCROW_MINIMUM_HOLD_HOURS_AFTER_DELIVERY`, default 0).

A seller marking an order as delivered **never** makes funds withdrawable by itself.

## Receipt fallback policy

Buyers do not always confirm receipt. The fallback policy is explicit and configurable in `config/kobbi.php` → `escrow`:

| Setting | Environment variable | Default | Meaning |
| --- | --- | --- | --- |
| `automatic_receipt_confirmation_enabled` | `ESCROW_AUTOMATIC_RECEIPT_CONFIRMATION_ENABLED` | `false` | Fallback is off until the business approves it and it is tested |
| `automatic_receipt_confirmation_days_after_delivery` | `ESCROW_AUTOMATIC_RECEIPT_CONFIRMATION_DAYS_AFTER_DELIVERY` | `7` | Days after a recorded delivery before auto-confirmation |
| `minimum_hold_hours_after_delivery` | `ESCROW_MINIMUM_HOLD_HOURS_AFTER_DELIVERY` | `0` | Extra hold before release |

When the fallback is enabled, a scheduled job auto-confirms orders that are delivered, past the window, and free of disputes. It records `order_receipts.confirmation_method = fallback_policy` and an audit log entry. The buyer is notified before the window ends. The policy must have automated tests before it is enabled in production.

## Disputes and refunds

- Opening a dispute moves the disputed amount from `store_locked` to `dispute_hold` and blocks release.
- A resolution for the seller returns the funds to `store_locked`, and release eligibility is evaluated again.
- A resolution for the buyer produces a full or partial refund posting, then a provider refund.
- Refunds are issued as the store (`POST /v1/refunds` with `X-Account-Id`) and debit the store's BACHs balance. BACHs returns neither the platform fee nor the processing fee, so the store's balance is short by Kobbi's commission. Kobbi sends its commission back to the store first (`POST /v1/transfers` to the store) when the refund is Kobbi's decision in the buyer's favour. The processing fee stays with the store.
- A bank dispute on a direct charge debits the store's balance, plus a dispute fee. If that takes the balance below zero, BACHs moves the shortfall from Kobbi's balance (Kobbi covers losses) as a `negative_balance` transfer, and Kobbi records it as a receivable from the store.
- Because the money never leaves the store's balance until Kobbi pays it out, refunds before withdrawal are always fundable.

## Settlements

`Settlements` groups escrow releases, commission, and fees into periodic settlement records per store, for statements and reconciliation. Settlement records summarize ledger activity; they never replace it.

## Withdrawals

- Withdrawals require the `finance.withdraw` permission, a verified payout account, and an `Idempotency-Key`.
- The amount must be ≤ the withdrawable balance, checked under a row lock on the store's ledger accounts.
- `RiskManagement` limits (daily and per-request maximums, store risk level) apply.
- Lifecycle: `requested → processing → completed`, or `→ reversed` on payout failure, or `rejected` before any ledger change.
- The payout is created as the store account with its approved payout destination (`pd_…`). The store's schedule is `manual`, so Kobbi always starts the payout. The payout fee is charged on top (`total_debited`) and is borne by the store. A create response does not confirm delivery: wait for `payout.paid`.
- **Locked funds can never be withdrawn.**

## Current implementation boundary

Delivery, buyer receipt, dispute holds and conditional escrow release are implemented. Release requires a recorded store-paid fee. Automatic receipt confirmation, independent risk holds, buyer-side dispute resolution, refunds and settlement statements remain unavailable.

# Escrow and settlement

Diagrams: [wallet-escrow-settlement.mmd](../diagrams/wallet-escrow-settlement.mmd), [order-fulfilment.mmd](../diagrams/order-fulfilment.mmd)

## Flow

| Step | Kobbi | BACHs |
| --- | --- | --- |
| 1 | A buyer checks out one store's cart. One order is created for that store. | — |
| 2 | Kobbi initializes payment. | `POST /v1/checkout-sessions` as the platform (no `transfer_data`, no `X-Account-Id`) |
| 3 | Kobbi verifies and reconciles the payment. | `checkout.completed` webhook, then `GET /v1/payments/{charge_id}` |
| 4 | The ledger posts the seller's proceeds to the store's **locked** account, and `escrow_records` is created with status `held`. | Money sits in Kobbi's platform balance |
| 5 | The seller accepts, prepares, and dispatches. A delivery is recorded. | — |
| 6 | The buyer confirms receipt (`OrderReceipts`), or the fallback policy applies. | — |
| 7 | If the order is eligible, `releaseEscrowFundsAfterBuyerConfirmsReceipt` transfers the seller's share and moves it from locked to **withdrawable**. | `POST /v1/transfers` to the store's connected account, `transfer_group` = order id, `Idempotency-Key` = `kobbi-transfer-ESCROW-RELEASE-<orderId>` |
| 8 | The seller requests a withdrawal from the withdrawable balance only. | — |
| 9 | The payout is processed and reconciled. | `POST /v1/payouts` with `X-Account-Id` = the store account; `payout.paid` or `payout.failed` |

The ledger entry for step 7 is posted only after BACHs accepts the transfer. If the charge has not settled into Kobbi's `available_balance` yet, BACHs returns `INSUFFICIENT_BALANCE`. The release job then receives `PaymentProviderFundsNotYetSettledException` and retries later with the same idempotency key. Funds stay locked in the meantime.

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
- Refunds use `POST /v1/refunds` and always debit Kobbi's platform balance. Before release nothing has gone to the store, so nothing needs recovering.
- After release, a refund or bank dispute still debits Kobbi's platform balance. Kobbi can take the store's share back with a transfer made as the store account (`destination: "self"`), but only while the money is still in the store's BACHs balance. These cases go through administrative review and a manual adjustment with an audit trail.

## Settlements

`Settlements` groups escrow releases, commission, and fees into periodic settlement records per store, for statements and reconciliation. Settlement records summarize ledger activity; they never replace it.

## Withdrawals

- Withdrawals require the `finance.withdraw` permission, a verified payout account, and an `Idempotency-Key`.
- The amount must be ≤ the withdrawable balance, checked under a row lock on the store's ledger accounts.
- `RiskManagement` limits (daily and per-request maximums, store risk level) apply.
- Lifecycle: `requested → processing → completed`, or `→ reversed` on payout failure, or `rejected` before any ledger change.
- The payout is created as the store account with its approved payout destination (`pd_…`). Transfer-funded balances are not paid out by BACHs automatic schedules, so Kobbi always starts the payout. A create response does not confirm delivery: wait for `payout.paid`.
- **Locked funds can never be withdrawn.**

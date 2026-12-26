# Wallet and ledger

## Implementation status

Ledger persistence, balanced internal posting, immutable database guards and
permission-scoped wallet reads are implemented. Escrow release, settlement and
withdrawal HTTP workflows remain unimplemented. BACHs adapters alone do not
authorize money movement.
See the [API inventory](../api/backend-api-inventory.md).


Every store has one wallet per currency. A wallet is **not** a pair of editable numbers. It is a view over a double-entry ledger.

## Ledger model

| Table | Purpose |
| --- | --- |
| `ledger_accounts` | Accounts with a type and currency. Store accounts reference `wallet_id`; platform accounts do not |
| `ledger_transactions` | One business event, with a unique `reference` and `idempotency_key` |
| `ledger_entries` | Debit or credit lines with positive `amount_minor`. Debits equal credits per transaction |

### Account types

| Account type | Owner | Meaning |
| --- | --- | --- |
| `provider_clearing` | Store | The store's BACHs connected-account balance, which Kobbi controls |
| `store_locked` | Store | Seller proceeds held in escrow: the **locked balance** |
| `store_withdrawable` | Store | Released proceeds: the **withdrawable balance** |
| `store_withdrawal_pending` | Store | Withdrawals in flight |
| `platform_commission` | Platform | Kobbi commission revenue |
| `store_processing_fees` | Store | BACHs processing fees borne by the store |
| `platform_fee_advances` | Platform | Processing fees Kobbi's balance paid on a store's behalf, until recovered |
| `buyer_refund_payable` | Platform | Refunds owed to buyers |
| `dispute_hold` | Store | Funds frozen by an open dispute |
| `advertising_prepaid` | Store | Prepaid campaign budget |
| `platform_advertising_revenue` | Platform | Earned advertising revenue |
| `manual_adjustment` | Platform | Counter-account for audited manual adjustments |

Balances: `locked = credits − debits` on `store_locked`, and `withdrawable = credits − debits` on `store_withdrawable`. Both are calculated from entries, or from a materialized balance updated in the same database transaction and checked by reconciliation.

## Transaction types and postings

| Transaction type | Debit | Credit |
| --- | --- | --- |
| Buyer payment verified | provider_clearing (gross) | store_locked (gross − commission), platform_commission |
| Processing fee recorded at settlement | store_locked | store_processing_fees |
| Processing fee advanced by Kobbi (`fee_paid_by: platform`) | platform_fee_advances | provider_clearing |
| Processing fee recovered from store | provider_clearing | platform_fee_advances |
| Escrow release | store_locked | store_withdrawable |
| Commission returned to fund a refund | platform_commission | store_locked |
| Refund (full or partial) | store_locked | buyer_refund_payable |
| Refund paid out by provider | buyer_refund_payable | provider_clearing |
| Dispute hold | store_locked | dispute_hold |
| Dispute released to seller | dispute_hold | store_locked |
| Withdrawal requested | store_withdrawable | store_withdrawal_pending |
| Withdrawal completed | store_withdrawal_pending | provider_clearing |
| Withdrawal reversed | store_withdrawal_pending | store_withdrawable |
| Campaign funded from wallet | store_withdrawable | advertising_prepaid |
| Campaign spend billed | advertising_prepaid | platform_advertising_revenue |
| Manual adjustment | as approved | as approved; requires administrator, reason, and audit log |

Charges are BACHs Connect direct charges on the store's account. Kobbi's commission is the checkout's `platform_fee`, which BACHs moves to Kobbi's balance at settlement. The BACHs processing fee is always the store's cost. BACHs reports it after settlement (`fees.amount`), along with who actually paid it (`fee_paid_by`). When Kobbi's balance paid it, Kobbi recovers it from the store's account with a transfer, so the net effect is always store-borne. Release from locked to withdrawable waits for the fee to be recorded.

When commission is taken at payment time, the seller's locked amount is already net of commission. The commission rate is read from `PlatformSettings` and recorded on the order, so later rate changes don't alter historical orders.

## Posting rules

Financial command key scope, payload matching, retention and uncertain provider retry behavior follow the [idempotency architecture](../architecture/idempotency-architecture.md).

- Only the Wallets service writes ledger tables, through a single posting command such as `postLedgerTransaction(LedgerTransactionData)`.
- The posting command:
  1. Requires a unique `reference` and `idempotency_key`. Replaying the same key with the same payload returns the original transaction; with a different payload it returns `409`.
  2. Validates that debits equal credits and that all entries share one currency.
  3. Runs in a database transaction, with `SELECT ... FOR UPDATE` on affected store accounts.
  4. Rejects postings that would make `store_withdrawable` or `store_locked` negative.
- Entries are immutable. Corrections are reversing transactions linked to the original.
- Amounts are integers in minor units (`App\Types\Money`). Do not use floating-point arithmetic for money anywhere, including the frontends.

## Target wallet API

`GET /api/v1/stores/{storeId}/wallet` returns `lockedBalance`, `withdrawableBalance`, and `pendingWithdrawals`. History comes from `/wallet/transactions` and is derived from ledger entries. It requires the `finance.view` permission.

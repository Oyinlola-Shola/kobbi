# Wallet and ledger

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
| `provider_clearing` | Platform | Money in Kobbi's BACHs platform balance, and in the stores' BACHs connected-account balances once released |
| `store_locked` | Store | Seller proceeds held in escrow: the **locked balance** |
| `store_withdrawable` | Store | Released proceeds: the **withdrawable balance** |
| `store_withdrawal_pending` | Store | Withdrawals in flight |
| `platform_commission` | Platform | Kobbi commission revenue |
| `platform_processing_fees` | Platform | Processing fees |
| `buyer_refund_payable` | Platform | Refunds owed to buyers |
| `dispute_hold` | Store | Funds frozen by an open dispute |
| `advertising_prepaid` | Store | Prepaid campaign budget |
| `platform_advertising_revenue` | Platform | Earned advertising revenue |
| `manual_adjustment` | Platform | Counter-account for audited manual adjustments |

Balances: `locked = credits − debits` on `store_locked`, and `withdrawable = credits − debits` on `store_withdrawable`. Both are calculated from entries, or from a materialized balance updated in the same database transaction and checked by reconciliation.

## Transaction types and postings

| Transaction type | Debit | Credit |
| --- | --- | --- |
| Buyer payment verified | provider_clearing (gross) | store_locked (seller proceeds), platform_commission, platform_processing_fees |
| Escrow release | store_locked | store_withdrawable |
| Refund (full or partial) | store_locked (and platform accounts when fees are refunded) | buyer_refund_payable |
| Refund paid out by provider | buyer_refund_payable | provider_clearing |
| Dispute hold | store_locked | dispute_hold |
| Dispute released to seller | dispute_hold | store_locked |
| Withdrawal requested | store_withdrawable | store_withdrawal_pending |
| Withdrawal completed | store_withdrawal_pending | provider_clearing |
| Withdrawal reversed | store_withdrawal_pending | store_withdrawable |
| Campaign funded from wallet | store_withdrawable | advertising_prepaid |
| Campaign spend billed | advertising_prepaid | platform_advertising_revenue |
| Manual adjustment | as approved | as approved; requires administrator, reason, and audit log |

BACHs deducts its processing fee from each charge before it reaches Kobbi's balance, so `platform_processing_fees` records the fee BACHs reports for the charge. Kobbi's commission is never a separate BACHs transfer: it is the part of the charge Kobbi does not transfer to the store at release.

When commission is taken at payment time, the seller's locked amount is already net of commission. The commission rate is read from `PlatformSettings` and recorded on the order, so later rate changes don't alter historical orders.

## Posting rules

- Only the Wallets service writes ledger tables, through a single posting command such as `postLedgerTransaction(LedgerTransactionData)`.
- The posting command:
  1. Requires a unique `reference` and `idempotency_key`. Replaying the same key with the same payload returns the original transaction; with a different payload it returns `409`.
  2. Validates that debits equal credits and that all entries share one currency.
  3. Runs in a database transaction, with `SELECT ... FOR UPDATE` on affected store accounts.
  4. Rejects postings that would make `store_withdrawable` or `store_locked` negative.
- Entries are immutable. Corrections are reversing transactions linked to the original.
- Amounts are integers in minor units (`App\Types\Money`). Do not use floating-point arithmetic for money anywhere, including the frontends.

## Wallet API

`GET /api/v1/stores/{storeId}/wallet` returns `lockedBalance`, `withdrawableBalance`, and `pendingWithdrawals`. History comes from `/wallet/transactions` and is derived from ledger entries. It requires the `finance.view` permission.

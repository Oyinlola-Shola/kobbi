# Wallets service

## Responsibility

Store wallets and the double-entry ledger, the financial source of truth. The only service that writes ledger tables. See `docs/payments/wallet-and-ledger.md`.

## Data ownership

`wallets`, `ledger_accounts`, `ledger_transactions`, `ledger_entries`

## Commands

- `createStoreWallet`
- `postLedgerTransaction` (balanced, idempotent, locked, immutable)

## Queries

- `getStoreWalletBalances` (locked, withdrawable, pending withdrawals)
- `getStoreLedgerEntries`

## Dependencies

Stores, `App\Types\Money`, `app/Databases` locking helpers.

## Events

- `LedgerTransactionPosted`

## Authorization boundaries

Balances and history need `finance.view` in the store. Posting commands are internal and never exposed directly through HTTP.

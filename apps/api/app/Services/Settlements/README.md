# Settlements service

## Responsibility

Groups escrow releases, commission, and fees into periodic settlement records per store for statements and reconciliation. Settlements summarize the ledger; they never replace it.

## Data ownership

`settlements`

## Commands

- `createStoreSettlementForPeriod`

## Queries

- `getStoreSettlements`
- `getSettlement`

## Dependencies

Wallets, Escrow.

## Events

- `SettlementCreated`

## Authorization boundaries

Stores need `finance.view` for their own settlements. Administrators can see all.

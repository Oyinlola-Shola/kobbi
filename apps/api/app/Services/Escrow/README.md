# Escrow service

## Responsibility

Holds seller proceeds as locked funds after verified payment and releases them to withdrawable when release conditions are met. See `docs/payments/escrow-and-settlement.md`.

## Data ownership

`escrow_records`

## Commands

- `holdOrderProceedsInEscrow`
- `releaseEscrowFundsAfterBuyerConfirmsReceipt`
- `refundEscrowedFunds`
- `placeDisputeHoldOnEscrow`

## Queries

- `isEscrowReleaseEligible`
- `getStoreEscrowRecords`

## Dependencies

Wallets (postings), OrderReceipts, Disputes, FraudPrevention, `EscrowConfiguration`, and `FundsTransferProviderInterface` (`BachsFundsTransferProvider`: recovers BACHs processing fees that Kobbi's balance advanced, from the store's account to Kobbi, and returns Kobbi's commission to the store before a buyer refund). Release itself moves no money at BACHs: the proceeds are already in the store's Kobbi-controlled balance and become withdrawable in the ledger.

## Events

- `EscrowFundsHeld`
- `EscrowFundsReleased`

## Authorization boundaries

No user-facing release endpoint. Release is triggered by receipt confirmation, the configured fallback policy, or an administrator dispute resolution. A seller marking an order as delivered never releases funds.

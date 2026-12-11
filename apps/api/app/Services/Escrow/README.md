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

Wallets (postings), OrderReceipts, Disputes, FraudPrevention, `EscrowConfiguration`, and `FundsTransferProviderInterface` (`BachsFundsTransferProvider`: `POST /v1/transfers` of the seller's share to the store's connected account, retried while BACHs reports the charge as not yet settled).

## Events

- `EscrowFundsHeld`
- `EscrowFundsReleased`

## Authorization boundaries

No user-facing release endpoint. Release is triggered by receipt confirmation, the configured fallback policy, or an administrator dispute resolution. A seller marking an order as delivered never releases funds.

# Escrow and settlement

See [payment architecture](payment-architecture.md) for the BACHs model and [wallet and ledger](wallet-and-ledger.md) for accounting.

## Release

A verified platform charge creates a held escrow record and credits the store's locked ledger balance. The money remains in the platform's BACHs balance. Delivery alone never releases it.

Release requires buyer receipt confirmation, recorded delivery, settled fee information, an elapsed configured hold period and no open dispute, risk hold or restriction. Automatic receipt confirmation is not implemented.

Escrow is always used for new marketplace payments. The platform's automatic payout schedule must be disabled to protect held funds. Sellers request payouts manually after a verified transfer releases their proceeds to the connected account.

Kobbi creates a durable transfer reference and sends the full seller proceeds to the connected account. Only a verified paid transfer moves locked funds to withdrawable. Insufficient available balance is retried. Unknown outcomes stay submitted for reconciliation.

## Refunds and disputes

An open dispute moves locked funds to the dispute hold. A seller resolution returns them to locked, and the release scheduler reevaluates eligibility. A buyer resolution creates a full refund obligation. Platform charges are refunded in platform context. Historical direct charges retain their original refund and commission-funding path.

Provider disputes block release. Automated provider evidence submission and complete loss accounting remain unavailable. Refunds after release require separate recovery and are not automated.

## Seller-requested payouts

A seller with `finance.withdraw` submits a request with an idempotency key. Only withdrawable funds can be reserved, subject to risk limits and destination checks. Kobbi creates the payout as the seller account and reconciles its status. The platform pays payout fees and records them as an expense. A failed payout reverses the reservation. A provider create response alone does not confirm delivery.

Keep platform automatic payouts disabled and maintain enough available balance for all outstanding held orders and refunds. BACHs does not enforce Kobbi's order-level release rules.

# Escrow service

Verified platform payments create held escrow records and locked store ledger balances. Receipt confirmation and delivery, settled fees, elapsed hold time and clear dispute and risk checks are required for release.

Release creates a durable BACHs transfer reference. The worker verifies a paid transfer before moving locked funds to withdrawable. An uncertain submission is reconciled by reference. Historical direct-charge records retain their original ledger release behavior.

Sellers request payouts through the Withdrawals service. No public endpoint can release escrow directly. See [escrow and settlement](../../../../../docs/payments/escrow-and-settlement.md).

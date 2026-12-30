# Withdrawals service

The service reserves withdrawable store funds plus a configured fee ceiling before submitting a payout. Locked funds are never available for withdrawal.

The request requires current `finance.withdraw` permission, password verification, the configured authenticator, a verified destination and an idempotency key. The worker rechecks provider controls, reconciles uncertain submissions by reference and posts verified completion or a linked reversal. Unresolved mismatches retain the reservation for review.

See [financial workflows](../../../../../docs/api/financial-workflows.md) for configuration and operational boundaries.

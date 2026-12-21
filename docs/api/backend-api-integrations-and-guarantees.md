# Platform integrations and operation guarantees

## Implemented integrations

- Public catalogue taxonomy reads and permission-scoped taxonomy writes are
  registered. Verification review and audited permission grants are available
  to authorized platform actors.
- R2 upload grants, completion checks, authorized private access and media
  removal are registered. The upload gateway and separate public/private
  buckets must be configured for a live deployment.
- Hosted BACHs account onboarding and live readiness checks are available for
  active store owners. `canSell` remains false. See
  [seller onboarding](../payments/seller-onboarding.md).
- BACHs payment, refund, transfer, payout and virtual-account adapters exist
  with fake-provider tests. Their presence does not expose a payment,
  withdrawal or virtual-account API.

## Planned guarantees

Payment webhook ingress, durable event processing, order reconciliation,
ledger posting, escrow release and financial operations are not registered
end-to-end. The [payment architecture](../payments/payment-architecture.md),
[ledger design](../payments/wallet-and-ledger.md) and
[idempotency design](../architecture/idempotency-architecture.md) describe
requirements for those workflows.

Future financial commands must use integer minor units, scoped idempotency keys,
balanced immutable postings and verified provider events. They must preserve
store isolation and prevent withdrawal of locked funds. Dashboard totals and
permissions must come from the server. See the
[implementation inventory](backend-api-inventory.md) for current boundaries.

## Later APIs

Advertising, subscriptions, domains, analytics, notification delivery and
real-time messaging remain planned. A buyer can start or reopen a store
conversation, but message send/read and support workflows are not registered.

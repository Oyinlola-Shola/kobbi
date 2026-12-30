# Platform integrations and operation guarantees

## Current integrations

- Public taxonomy reads and permission-scoped taxonomy writes are registered.
- R2 upload grants, completion checks, authorized private access and removal require configured storage and an upload gateway.
- BACHs onboarding, readiness, platform-owned escrow checkout, read-only payment status and signed webhook ingestion are implemented. Historical direct charges remain supported for reconciliation. Webhooks are persisted before scheduled verification and ledger posting.
- Virtual-account reads are permission scoped. Provisioning requires an active provider capability and a separate configuration gate.
- Optional inbox email uses queued jobs and checks current preferences. Transactional security mail is independent of optional notification preferences.

## Financial boundaries

Payment collection defaults off. Platform escrow transfers, balance snapshots, full refunds, destination verification, withdrawals and settlement statements are implemented behind operational gates. The selling gate also checks live provider controls and explicit financial verification. The ledger accepts internal balanced postings and rejects mutation of posted entries. Wallet reads require store finance permission.

The [payment architecture](../payments/payment-architecture.md), [ledger design](../payments/wallet-and-ledger.md) and [idempotency design](../architecture/idempotency-architecture.md) describe the required financial behavior. See the [completion audit](pr21-completion-audit.md) for remaining work.

## Deployment verification

Live BACHs, R2, Turnstile, mail, shared cache and queue configuration require separate deployment verification. Fake-provider tests do not establish live acceptance. Sponsored serving and private real-time broadcasting require separate configuration. Push delivery is unavailable.

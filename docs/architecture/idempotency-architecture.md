# Financial command idempotency

Financial commands use durable, database-enforced idempotency. The command
boundary owns the key and request fingerprint; repositories persist claims and
results. Controllers pass validated intent to commands and never implement
idempotency themselves.

## Scope and storage

Every consequential financial command requires an `Idempotency-Key`. Scope a
claim by authenticated actor, operation, and tenant/store where applicable.
Persist a unique scoped key, canonical request fingerprint, state, resulting
business-record identifier, and timestamps. Store provider references and the
minimum response data needed to resolve a retry. Never persist credentials,
card data, or raw request bodies for replay.

Use a unique database constraint as the concurrency authority. Claim the key
and create the local business operation in the same database transaction. A
ledger posting also has a unique operation reference and idempotency key; the
ledger's uniqueness is a second financial integrity boundary.

## Payload matching and replay

Build the fingerprint from the operation name, authenticated actor, tenant,
and normalized validated client intent. Exclude transport-only values and
volatile server calculations. Persist server-calculated amounts, prices,
fees, and policy decisions as snapshots on the business operation so later
catalogue or configuration changes do not change a replay.

- A new key creates one durable operation claim.
- The same scoped key and fingerprint returns the existing operation and its
  original result or current state; it never repeats the financial effect.
- The same scoped key with a different fingerprint returns `409` with a stable
  `IDEMPOTENCY_KEY_REUSED` application code.
- A concurrent duplicate reads the winning claim after the unique-key conflict.
  It returns the same result or a pending operation response; it does not start
  a second provider call or ledger posting.

Use the same behavior for checkout, payment initialization, verified webhook
processing, refunds, withdrawals, receipt-triggered release, and ledger
postings. Webhook delivery has its own unique provider/event identifier in
addition to the financial operation key.

## Retention and provider retries

Keep financial claims and their fingerprints for the lifetime of their
financial records. Do not expire a key while the order, payment, refund,
withdrawal, payout, or ledger record remains addressable. API retries return the
existing operation reference rather than replaying a stored response body.

Provider idempotency keys are stable per operation and use the same immutable
provider request snapshot. Retry a provider write with that key only inside the
provider's documented idempotency window and only when the request is identical.
For an uncertain outcome, reconcile by provider reference, webhook, or an
explicit provider read before another write. After the provider's cache window
expires, never assume that reuse of the key prevents a duplicate effect.

A successful provider response may be recorded and processed idempotently.
Definitive rejections can be returned from the existing operation. Timeouts,
connection loss, malformed responses after a write, or crashes between provider
success and local persistence leave the operation unresolved; they must not be
converted into a fresh operation on retry. Queue retries use the same operation
identity and are safe only when the consumer's write is idempotent.

## Boundaries

Database transactions cover the claim and local state changes, not a network
call. Persist an in-progress state before calling a provider, then persist the
verified result in a new transaction. Ledger rows remain immutable; duplicate
posting returns the original transaction and corrections use linked reversals.

Retention cleanup may remove non-financial diagnostic data only after its
separate documented retention period. It must not delete financial claims,
provider references, ledger keys, or records needed for reconciliation and audit.

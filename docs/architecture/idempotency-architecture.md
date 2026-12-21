# Idempotency architecture

This contract applies to financially consequential commands in the Kobbi API.
It defines the behavior to implement as each command is built; it does not
claim that the unbuilt commerce and finance operations already enforce it.

## Scope and ownership

Require `Idempotency-Key` for checkout, payment initialization, receipt
processing, withdrawal requests, refunds, wallet postings, campaign payments
and other commands that can reserve stock, create a financial obligation, or
move value. Each endpoint documents whether a key is required. A missing or
malformed required key is a `422 REQUEST_VALIDATION_FAILED` response.

The authenticated actor owns the client key. Persist the key digest, request
fingerprint, operation reference and replayable result or result reference on
the durable command/domain record. Scope uniqueness to actor, operation and
tenant/resource context; use a non-null PostgreSQL unique constraint for that
scope. A key used for one store or command cannot identify another store's
operation. Resolve records through the same authorization and tenant checks as
the original command, returning 404 for inaccessible store records.

Use a high-entropy client-generated key and retain only its cryptographic
digest where lookup requires it. Do not store credentials or full request
bodies for replay. Keep the digest, fingerprint and operation reference for at
least the lifetime of the associated financial/audit record. No short-lived
Redis key or cache entry may be the duplicate-prevention authority.

## Request matching and replay

Validate and normalize the command before calculating a SHA-256 fingerprint
over canonical JSON containing the operation, actor/tenant scope and validated
business intent. Sort object keys, preserve array order, and exclude the
idempotency header, authentication material and transport-only fields. Server
prices, permissions and other mutable state are resolved on first execution
and persisted in the operation snapshot; a replay returns that original
operation and never silently recalculates it.

- Same scoped key and same fingerprint: return the original operation/result
  without repeating its state change or external effect.
- Same scoped key and different fingerprint: return `409 REQUEST_CONFLICT`.
- New key: execute once and persist the operation and idempotency metadata.
- Concurrent matching requests: a database uniqueness constraint selects one
  winner; the other request reloads and returns the winning operation.

For database-only commands, claim the key, apply the business change and save
the replay reference in one PostgreSQL transaction. A rollback before commit
leaves no completed operation, so the client may retry with the same key.
Lock affected inventory, wallet or ledger rows in that transaction. Do not
commit a success result separately from the state change.

## External effects and uncertain outcomes

Persist a stable Kobbi operation/reference before calling a provider. Derive
the provider idempotency key from that persisted reference and reuse it for
every permitted retry. For BACHs, existing examples include
`kobbi-payment-<reference>` and `kobbi-refund-<reference>`; do not derive a new
provider key from each HTTP attempt.

A timeout or provider `5xx` is an uncertain outcome, not proof of failure.
Keep the operation pending/uncertain, reconcile it using documented provider
reads or verified events, and retry only with the same provider key while the
provider's official idempotency guarantee permits it. BACHs documents a
24-hour cache for successful JSON responses; after that window, an uncertain
write must be reconciled before any retry. Never automatically issue the same
effect with a fresh key after the provider guarantee expires. Escalate an
unresolved outcome for reconciliation. Do not assume a failure or reverse
ledger balances solely because the client timed out.

Return a pending operation reference or `202` when the outcome is not yet
known. A client and any gateway retry the same command with the same key;
they never substitute a new key because a response was lost. `retryable` and
`Retry-After` describe transport recovery only; they do not override the
endpoint's idempotency or provider reconciliation rules.

## Separate deduplication contracts

Provider webhook delivery is deduplicated by `(provider, provider_event_id)`
and processed transactionally/asynchronously; it is not a client command key.
Message sends use their own `(sender, conversation, clientMessageId)` key and
body matching contract. Store connected-account setup also has a durable
provider-call claim and its own reconciliation rules. These identities and
lifetimes must not be conflated with financial command keys.

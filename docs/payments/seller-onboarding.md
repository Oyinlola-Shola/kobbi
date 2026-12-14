# Seller onboarding and verification

## Implemented boundary

An authenticated active store owner can request a hosted BACHs link with
`POST /api/v1/stores/{storeId}/onboarding-links` and a JSON `country` containing
the account's two-letter uppercase country code. The owner and contact email
come from the authenticated account, not the request. The country must match
the original request on subsequent attempts. Other users, inactive owners, and
other stores receive 404. Return and refresh URLs come from the HTTPS
`BACHS_ONBOARDING_RETURN_URL` and `BACHS_ONBOARDING_REFRESH_URL` settings;
the client cannot supply them. The short-lived URL is returned with `no-store`
and is not persisted.

The API persists one account creation claim per store before calling BACHs,
including the request snapshot and stable idempotency key. A mapped account can
resume onboarding without being recreated. A claim with no mapped account
means the outcome is unresolved: the API refuses to create another account,
even after a provider rejection, timeout, invalid response, crash, or loss of
database connectivity. An operator must reconcile it with BACHs; there is no
automated reconciliation or administrative repair endpoint yet. Never simply
delete the claim or retry after the provider's idempotency window expires.

Before issuing a link the API sets NGN payouts to manual, reads the schedule
back, and checks that BACHs reports platform loss and fee responsibility and
that seller dashboard schedule changes and manual withdrawals are disabled.
A single schedule setup attempt is claimed durably before the write. A
subsequent attempt reads the schedule first: if manual is confirmed, it can
continue; otherwise it stops for reconciliation rather than repeating an
uncertain write. A later change away from manual also blocks onboarding and
requires investigation. If a schedule was already manual, that observation
consumes the one setup attempt, so later drift is not automatically overwritten.

`GET /api/v1/stores/{storeId}/verification` reads the mapped account and payout
schedule directly from BACHs. Its `providerReady` is a point-in-time
observation requiring active NGN card and bank-transfer payment capabilities,
active payouts, manual NGN payouts, and the controls above. Missing fields,
unknown capability statuses, restrictions, and absent schedules never count as
ready. Provider request errors are surfaced, not replaced with stale success.
No browser redirect or seller input sets a verification status.

`canSell` is **always false**: it is server-derived and fail-closed until
checkout, escrow, and a fresh authorization gate exist. No sales threshold or
verification badge is inferred. This onboarding increment does not implement
publication or checkout authorization. Any publication or payment integration
must enforce a fresh backend eligibility decision; the status response alone
does not authorize those operations.

## Safety limitations and remaining work

- BACHs documents manual schedules **per currency**, not globally. Only NGN is
  configured and observed here. Any future currency needs its own schedule and
  a separately gated payment path.
- Account creation and payout setup are separate provider calls. BACHs does
  not document atomic creation with manual payouts or whether absent schedules
  are automatically paid. The API cannot guarantee the interval before
  configuration, nor that already initiated payouts are cancelled. Do not
  collect funds until the end-to-end escrow controls are proven.
- A fresh read is a snapshot, not an irrevocable guarantee. Provider-side
  changes, provider-initiated payouts, concurrent operations, and a check/use
  race need explicit controls and reconciliation before accepting payments.
  The dashboard switches limit the seller, not the platform API key.
- No signature-verified Connect webhook processing, event deduplication,
  historical status audit, or automated reconciliation is implemented.
  The status endpoint reads live rather than persisting a stale verification
  decision; failed reads return an error.
- The original account creation request body is reconstructible from the
  stored snapshot and documented adapter constants, but no retry is attempted.
  BACHs caches only successful JSON responses for 24 hours; an uncertain write
  must be reconciled before any retry, including with the same key.
- Store fee recovery, ledger integration, manual payout release after receipt,
  first-party return/refresh pages, privacy review, API contract updates, and
  sandbox end-to-end verification remain outstanding. Never expose the store
  as eligible merely because BACHs returned an active capability.

## Provider references

- [Create a connected account](https://docs.bachs.io/api-reference/accounts/create-an-account)
- [Connected-account fields and capability statuses](https://docs.bachs.io/connect/reference/fields)
- [Hosted onboarding](https://docs.bachs.io/connect/onboarding)
- [Payout schedules](https://docs.bachs.io/guides/payouts/payout-schedules)
- [Connected-account payouts](https://docs.bachs.io/connect/payouts)
- [Idempotency and uncertain writes](https://docs.bachs.io/guides/idempotency)
- [Kobbi payment architecture](payment-architecture.md)

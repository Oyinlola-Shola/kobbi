# Seller onboarding and verification

## Current implementation boundary

The API has a `ConnectedAccountProviderInterface` adapter that creates BACHs
connected accounts, creates hosted onboarding links, and requests manual payout
schedules. Its provider tests use faked HTTP responses. The adapter is not
wired to a store lifecycle.

The initial store foundation now creates draft stores for authenticated users,
atomically creates an active owner membership, and lists only stores where the
requesting user is an active owner. It does not publish stores or enable
selling. `StoreVerification` still contains only directory markers. There is
no connected-account status reader or Connect webhook processor, so the API
cannot retain a BACHs account reference or prove that any capability is active.
Production seller verification is not implemented.

The BACHs payment adapter can create and verify provider checkout sessions, but
the `Checkouts` and `Payments` services also contain only directory markers.
No application flow reads a persisted store account, checks active capabilities
before checkout, or processes Connect/payment webhooks.

Seller eligibility rules, supported store countries, manual review criteria,
verification-badge meaning, and the capabilities required for each action also
need explicit product decisions. Do not infer them from account-link return
URLs, an empty requirements list, or a seller-provided status.

## Confirmed BACHs behavior

The current Kobbi provider setup requests direct-charge capabilities, assigns
loss and fee responsibility to the platform, and selects the Express dashboard.
BACHs documents Express as a hosted-details flow while the platform retains
loss responsibility and the ability to control payouts. Keep these
responsibilities aligned with the [payment architecture](payment-architecture.md);
they are fixed when an account is created.

BACHs documents that onboarding links are short-lived and should be generated
when the user is ready and redirected to immediately. Returning to Kobbi does
not prove completion. `account.updated` should trigger a fresh account read,
and a capability is usable only when its `capability.updated` status is
`active`. An empty outstanding-requirements list alone is not proof that a
capability is active. The documented account read is
`GET /v1/accounts/{account_id}`.

Official references:

- [Connect setups](https://docs.bachs.io/connect/reference/setups)
- [Hosted onboarding](https://docs.bachs.io/connect/guides/hosted-onboarding)
- [Monitoring onboarding](https://docs.bachs.io/connect/guides/monitor-onboarding)
- [Connected-account fields](https://docs.bachs.io/connect/reference/fields)

## Safe implementation order

1. Extend store persistence and membership contracts before adding seller
   operations. Every seller-facing operation must resolve the store through a
   store-scoped repository and authorize the active owner; do not accept a
   client-supplied owner, provider account reference, or verification state.
2. Provision the BACHs account through a command only after the remaining store
   lifecycle prerequisites are defined.
   Persist provisioning state and the provider reference; handle uncertain
   provider outcomes without blindly creating another account. Confirm
   BACHs' idempotency guarantees and retention before enabling live retries.
3. Generate an onboarding link only for an authenticated, authorized store
   owner who explicitly starts or resumes onboarding. Supply trusted,
   configured first-party return and refresh URLs. Do not persist or email the
   one-time link; the refresh path must create a fresh link.
4. Add durable, signature-verified Connect webhook intake and event
   deduplication. Re-read the mapped connected account after `account.updated`;
   apply each `capability.updated` state change, including later restrictions.
   Never update verification from a browser redirect.
5. Define approved seller eligibility and badge rules. Gate each payment or
   payout action on the specific required active capabilities and Kobbi's
   persisted account mapping. Keep manual payouts enforced independently of
   onboarding completion.
6. Add tests for owner authorization, cross-store concealment, retries,
   duplicate/out-of-order events, inactive or restricted capabilities, and
   attempts to spoof provider state. Verify the complete flow with BACHs
   sandbox before making any production-readiness claim.

The detailed dependency gates are in phases 03, 04, 09, and 13 of the
[backend coding roadmap](../backend-coding-roadmap.md). Until those gates and
provider configuration are verified, onboarding and production KYC must be
described as unavailable.

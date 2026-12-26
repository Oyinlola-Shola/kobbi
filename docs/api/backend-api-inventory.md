# Backend API implementation inventory

The [registered route inventory](registered-routes.md) is the source for
available methods and paths. The [target contracts](target-api-contracts.md)
and [backend roadmap](../backend-coding-roadmap.md) describe additional work.
All paths below are relative to `/api/v1`.

## Status definitions

**Implemented** means the described bounded operation has a route, persistence
where needed, authorization checks and automated tests. **Partial** means
some operations exist while the wider domain remains incomplete. **Planned**
means the end-to-end API is absent. Provider adapters, directory markers,
frontend fixtures and design documents do not establish a working workflow.
Production provider acceptance and client end-to-end behavior require separate
verification.

## Current coverage

| Area | Status | Implemented and remaining |
| --- | --- | --- |
| Authentication | Partial | Registration, login, logout, reset, verification, sessions, tokens, TOTP and passkeys exist. Recovery codes and lost-authenticator recovery remain absent. |
| User account | Implemented | Owned profile, addresses, preferences, activity and inbox reads. |
| Public catalogue | Partial | Search, comparison, Q&A moderation and verified-purchaser reviews exist. Seller commerce history remains absent. |
| Discovery | Partial | Organic home, feed, categories, deals, follows and opt-in search activity exist. Sponsored placement and attribution remain absent. |
| Stores | Partial | Settings, roles, invitations, verification and provider readiness exist. The selling gate remains closed while financial controls are incomplete. |
| Catalogue management | Partial | Scoped product, variant, image, collection and publication operations exist. Seller commerce-history views remain absent. |
| Inventory | Implemented for checkout | Stock adjustments, movement history, reservations, expiration and consumption are covered by PostgreSQL tests. |
| Media | Implemented | R2 upload grants, completion checks, private access and removal exist. Live R2 acceptance requires deployment verification. |
| Carts and orders | Implemented behind selling gate | Persistent carts, delivery options, idempotent single-store checkout, reservations, order views and cancellation exist. |
| Payments | Partial | Direct-charge initialization, owned status, signed webhook ingestion, verification and ledger posting exist. Platform-paid fee recovery and production reconciliation remain absent. |
| Wallets and escrow | Partial | Immutable balanced ledger, protected balances, permission-scoped reads, holds and conditional escrow release exist. |
| Fulfilment and disputes | Partial | Delivery, buyer receipt, dispute evidence, holds and seller resolution exist. Buyer resolution and refunds remain absent. |
| Finance | Partial | Masked virtual-account reads and gated provisioning exist. Withdrawals and settlement statements remain absent. |
| Advertising | Partial | Campaign management and platform moderation exist. Funding, serving and event attribution remain absent. |
| Notifications and messaging | Partial | Inbox, optional queued email, messages, read cursors, reporting, blocking and support assignment exist. Push and private real-time broadcasting remain absent. |
| Administration | Partial | Permission-scoped dashboards, restrictions, verification, moderation, support, audit, ledger and webhook reconciliation reads exist. Withdrawal and settlement views remain absent. |

See the [completion audit](pr21-completion-audit.md) for production boundaries and the [operations guide](marketplace-operations.md) for request details.

## Verification and boundaries

- Account and security behavior is covered by `apps/api/tests/Feature/Api/V1`.
- Catalogue and discovery coverage lives in `tests/Feature/Api/V1/Catalogue`.
- Media and verification coverage lives in `tests/Feature/Api/V1/Media` and
  `tests/Feature/Apis/Bachs`. Provider tests use HTTP fakes.
- Inventory locking is tested in `tests/Feature/Services/Inventory` using PostgreSQL.
- Run `php artisan test` from `apps/api` against a disposable PostgreSQL
  database. A passing fake-provider test does not verify live provider access.
- The protected route group shares five requests per minute per user. Use a
  shared cache store across API instances. Public authentication routes have
  their separate IP-based throttle.

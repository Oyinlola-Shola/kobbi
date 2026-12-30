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
| Authentication | Partial | Registration, login, reset, verification, sessions, tokens, TOTP and passkeys exist. Recovery codes and lost-authenticator recovery remain absent. |
| User account | Implemented | Owned profile, addresses, preferences, activity and inbox. |
| Public catalogue | Implemented | Search, comparison, Q&A moderation, verified-purchaser reviews and seller commerce history. |
| Discovery | Implemented | Organic discovery, opt-in personalization and separately funded sponsored placements. |
| Stores | Implemented behind gates | Settings, roles, invitations, verification and provider readiness. |
| Catalogue management | Implemented | Scoped products, variants, images, collections and publication. |
| Inventory | Implemented | Stock adjustments, movement history, reservations, expiration and consumption. |
| Media | Implemented | R2 upload grants, completion checks, private access and removal. Live acceptance requires deployment verification. |
| Carts and orders | Implemented behind selling gate | Persistent carts, delivery options, idempotent checkout, reservations, order views and cancellation. |
| Payments | Implemented behind gates | Platform escrow initialization, read-only status, signed webhooks, verification, transfer reconciliation and ledger posting. Historical direct charges retain fee recovery. Live reconciliation remains unverified. |
| Wallets and escrow | Implemented | Immutable balanced ledger, protected balances, risk holds and conditional release. |
| Fulfilment and disputes | Partial | Delivery, receipt, evidence, seller resolution and full buyer refunds exist. Partial refunds remain absent. |
| Finance | Implemented behind gates | Masked virtual-account reads, provisioning, verified withdrawal reservations and reconciliation, and settlement statements. |
| Advertising | Implemented behind gate | Campaign moderation, funding, serving and deduplicated billable event attribution. |
| Notifications and messaging | Implemented | Inbox, optional queued email, messages, read cursors, reporting, blocking, support assignment and private real-time events. |
| Administration | Implemented | Permission-scoped dashboards, restrictions, verification, moderation, support, audit, ledger and reconciliation views. |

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

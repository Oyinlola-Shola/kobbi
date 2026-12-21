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

| Area | Status | Implemented | Remaining |
| --- | --- | --- | --- |
| Authentication | Implemented | Registration, session/token login, logout, password reset/change, email verification, device revocation, TOTP enrollment and login, WebAuthn passkeys. Turnstile protects registration and login. | Recovery codes and lost-authenticator recovery are absent. Email verification is not a general access gate. Client enrollment and mobile integration need end-to-end verification. |
| User account | Implemented | Own profile, addresses and preferences with ownership checks and cursor-paginated addresses. | Buyer dashboard, activity and persistent wishlist are not registered. Preferences do not deliver notifications. |
| Public catalogue | Implemented | Active taxonomy, store profiles, eligible product lists and details, discounted variants, search suggestions and catalogue index. Public responses omit exact stock and private media. | Full search results, comparisons, reviews and product Q&A are not registered. |
| Discovery | Partial | Home rails and curation from published content, category pages, deals, cursor feed, store follows and opt-in search activity. Guests receive chronological feed results. | Sponsored placement, advertising attribution and broader recommendation workflows are absent. Editorial output depends on eligible published content. |
| Stores | Partial | Draft creation and active owner listing, public profile and cover, hosted BACHs onboarding, live provider readiness and private verification evidence review. | Store settings and membership/role management APIs are absent. Verification readiness is informational; `canSell` remains false. No production selling gate is enabled. |
| Catalogue management | Implemented | Owner-scoped draft creation/editing, variant lifecycle, ordered images, publish/unpublish/archive, collection lifecycle and platform taxonomy management. | Broader staff permissions, reviews and commerce history are not exposed. Product publication is not authorization to accept payments. |
| Inventory | Partial | Owner stock reads and adjustments, append-only movements, reservation/release/consumption commands and scheduled expiry, PostgreSQL concurrency tests. | No checkout/order HTTP flow invokes reservations. Movement-history and staff-permission APIs are absent. |
| Media | Implemented | Signed R2 upload grants, completion validation, private access authorization, removal and store-verification evidence. | Live R2 acceptance and operational cleanup need deployment verification. |
| Carts | Partial | Public `POST /carts` validates and prices submitted lines by store using server catalogue data. | This is a quote, not a persistent buyer cart or stock reservation. Checkout is absent. |
| Orders and checkout | Planned | Inventory primitives and cart pricing exist. | Persistent carts, shipping quotes, single-store checkout, order history and cancellation are not registered. |
| Payments and webhooks | Planned | BACHs provider adapters and signature verification have isolated tests; connected-account onboarding is available. | Payment initialization/status and webhook ingress, durable reconciliation and provider-confirmed posting are absent. |
| Wallets and escrow | Planned | Architecture and ledger design are documented. | Ledger persistence/posting, wallet reads, escrow holds/releases and settlement workflows are absent. |
| Fulfilment and disputes | Planned | No registered buyer receipt, delivery or dispute workflow. | Delivery tracking, receipt confirmation, dispute evidence/resolution and financial holds remain. |
| Finance and withdrawals | Planned | BACHs transfer/payout/virtual-account adapters exist. | Wallet-backed withdrawals, financial authorization, fee recovery, refund execution and reconciliation queues remain. |
| Advertising | Planned | Architecture describes campaign lifecycle. | Campaign management, moderation, funding and event intake are absent. |
| Notifications and activity | Planned | User notification preferences can be stored. | Notification inbox/delivery and activity history are absent. |
| Messaging | Partial | Authenticated buyers can start or reopen their store conversation. | Messages, read cursors, reporting, support assignment and real-time delivery are absent. |
| Administration | Partial | Permission grant, taxonomy changes and verification queue/decisions with platform authorization. | Dashboards, moderation, user/store restrictions, support and finance operations are absent. |
| Dashboards and SaaS | Planned | Design documents and client contracts exist. | Backend dashboards, subscriptions, domains, analytics and billing are not registered. |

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

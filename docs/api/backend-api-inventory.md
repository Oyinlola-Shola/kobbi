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
| Public catalogue | Partial | Active taxonomy, store profiles, eligible product lists and details, discounted variants, search suggestions, paginated search, comparison and product Q&A. Public responses omit exact stock and private media. | Verified-purchase reviews and ratings remain absent. |
| Discovery | Partial | Home rails and curation from published content, category pages, deals, cursor feed, store follows and opt-in search activity. Guests receive chronological feed results. | Sponsored placement, advertising attribution and broader recommendation workflows are absent. Editorial output depends on eligible published content. |
| Stores | Partial | Draft creation and active owner listing, public profile and cover, hosted BACHs onboarding, live provider readiness and private verification evidence review. | Settings, custom roles, invitations and membership changes are available. Verification readiness is informational; `canSell` remains false. No production selling gate is enabled. |
| Catalogue management | Partial | Permission-scoped draft creation/editing, variant lifecycle, ordered images, publish/unpublish/archive, collection lifecycle and platform taxonomy management. | Verified-purchase reviews and commerce history are not exposed. Product publication is not authorization to accept payments. |
| Inventory | Partial | Permission-scoped stock reads and adjustments, append-only movements, reservation/release/consumption commands and scheduled expiry, PostgreSQL concurrency tests. | Movement history is available. No checkout/order HTTP flow invokes reservations. |
| Media | Implemented | Signed R2 upload grants, completion validation, private access authorization, removal and store-verification evidence. | Live R2 acceptance and operational cleanup need deployment verification. |
| Carts | Partial | Public `POST /carts` quotes submitted lines. Authenticated cart endpoints persist buyer/store-specific variant quantities and return current server prices. | Cart items do not reserve stock. Checkout is absent. |
| Orders and checkout | Planned | Inventory primitives and cart pricing exist. | Shipping quotes, single-store checkout, order history and cancellation are not registered. |
| Payments and webhooks | Planned | BACHs provider adapters and signature verification have isolated tests; connected-account onboarding is available. | Payment initialization/status and webhook ingress, durable reconciliation and provider-confirmed posting are absent. |
| Wallets and escrow | Planned | Architecture and ledger design are documented. | Ledger persistence/posting, wallet reads, escrow holds/releases and settlement workflows are absent. |
| Fulfilment and disputes | Planned | No registered buyer receipt, delivery or dispute workflow. | Delivery tracking, receipt confirmation, dispute evidence/resolution and financial holds remain. |
| Finance and withdrawals | Planned | BACHs transfer/payout/virtual-account adapters exist. | Wallet-backed withdrawals, financial authorization, fee recovery, refund execution and reconciliation queues remain. |
| Advertising | Planned | Architecture describes campaign lifecycle. | Campaign management, moderation, funding and event intake are absent. |
| Notifications and activity | Partial | User preferences, message-triggered inbox notifications and read state. | Other notification producers, external delivery and activity history remain absent. |
| Messaging | Partial | Buyers can start conversations, participants can send and read messages, and read cursors advance monotonically. Store staff need `messages.manage`. Message sends create in-app notifications for the buyer or store owner. | Reporting, support assignment and real-time delivery remain absent. |
| Administration | Partial | Permission grant, taxonomy changes and verification queue/decisions with platform authorization. | Dashboards, moderation, user/store restrictions, support and finance operations are absent. |
| Dashboards and SaaS | Planned | Design documents and client contracts exist. | Backend dashboards, subscriptions, domains, analytics and billing are not registered. |

See [marketplace API operations](marketplace-operations.md) for request shapes and permission boundaries.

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

# Backend coding roadmap

Work through this checklist one item at a time. Complete phases **00–15 in order**.
Phase 16 is optional and must not delay the core marketplace.
Each checkbox represents a focused implementation task, not an empty scaffold.

## Starting point

At creation, Users reference operations, authentication/account routes, identity
migrations, Money, BACHs adapters and associated tests already exist.
Registered routes now cover account, catalogue, media and store verification;
buyer commerce, finance, dashboards and messaging remain largely unimplemented.
Frontend mocks and typed adapters are not proof that their backend endpoints exist.

Reuse working code. Do not rebuild authentication or provider adapters from scratch.
Keep Laravel 13.46.0, PHP 8.5, PostgreSQL, Redis and the existing modular monolith.
Use the [API inventory](api/backend-api-inventory.md) for endpoint paths and contracts.

## How to complete a task

- Implement the needed migration, repository contract, command/query, policy and resource.
- Keep database access in repositories and business rules out of controllers/frontends.
- Use CQRS naming, dependency injection and Laravel's lifecycle; use `App\Types\Money` and PostgreSQL `*_minor` bigint columns.
- Add `index.php` markers; write no source comments; keep every file at most 250 lines.
- Add focused tests for the new behavior, authorization, invalid input and retries.
- Update shared API types and affected documentation; do not silently fall back to mocks.
- Mark an item complete only after its implementation and relevant tests pass.

Run all tests/builds on GitHub using [Kobbi CI](deployment/github-ci.md); use targeted API filters during each task.
Phase gates require an unfiltered successful run; run `composer dump-autoload` after service class changes before publishing.
The gates below are acceptance criteria, not claims of current completion.

## 00 — Confirm the baseline and contracts

- [x] 00.01 Existing PostgreSQL API baseline passed: 130 tests; [GitHub run](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49139965710), commit `11199c4`.
- [x] 00.02 Compare registered routes, migrations and real implementations with the [API inventory comparison](api/backend-api-inventory.md#route-migration-and-implementation-comparison); inspected commit `d7cbbb3`, with API and repository validation jobs passing in [GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49561560852).
- [x] 00.03 Confirm response and money contracts; current behavior and gaps are recorded in [API overview](api/api-overview.md#current-response-behavior), with the full GitHub CI run passing at commit `59465eb`.
- [x] 00.04 Define consistent 401, 403, cross-store 404, 409, 422, 429 and retryable-error responses; implementation, shared contracts and authorization/validation coverage passed 98 focused API tests (989 assertions) in [GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49570932954).
- [x] 00.05 Define idempotency storage, payload matching, retention and retry behavior for financial commands; contract is documented in [idempotency architecture](architecture/idempotency-architecture.md), implementation remains with each financial command.
- [x] 00.06 Confirm configuration access, queue workers, scheduling and isolated test environments; runtime settings now use `app/Configs`, scheduler/Redis worker and PostgreSQL test boundaries are documented, and [full GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49575832549) passed at `9683ad2`.

**Gate:** Existing tests pass and the next implementation tasks have agreed contracts.

## 01 — Connect existing authentication and account APIs

- [x] 01.01 Verify registration, cookie login, token login, logout and `/users/me` end to end; GitHub ran 17 focused API tests (104 assertions), including successful CSRF-cookie session login, in [run 49577230980](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49577230980).
- [x] 01.02 Test CSRF, Turnstile, rate limits, revoked sessions and invalid/expired credentials; 40 focused API tests (311 assertions) passed in [GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49578341213).
- [x] 01.03 Verify existing password reset/change, email verification, authenticators, passkeys and devices; 44 focused API tests (405 assertions) passed in [GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49579397609).
- [x] 01.04 Implement authorized profile updates without accepting platform roles from the client; ownership, protected fields, email normalization/verification invalidation, duplicate emails and failed updates passed 6 focused API tests (41 assertions) in [GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49580446209).
- [x] 01.05 Implement own-address CRUD and user preferences with validation and ownership tests; pagination, ownership, cross-user 404, normalization, defaults and sparse updates passed 13 focused API tests (144 assertions) in [GitHub CI](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49581531803).
- [ ] 01.06 Connect web sessions and mobile HTTP authentication, secure token storage and logout/revocation.
- [ ] 01.07 Verify signed-in users cannot reopen sign-in/sign-up forms and can do so after logout.

**Gate:** Both clients use real authentication; failures never masquerade as signed-out success.

## 02 — Establish audit, platform access and tenant isolation

- [ ] 02.01 Implement append-only audit writes with authenticated actor, reason, subject and correlation ID.
- [ ] 02.02 Implement separate platform `admin`/`superadmin` roles and an allowlisted permission matrix.
- [ ] 02.03 Provide audited initial-superadmin provisioning; public registration never grants administration.
- [ ] 02.04 Create store, role, permission and membership schema with uniqueness constraints.
- [ ] 02.05 Implement `verifyStoreMemberHasPermission` and store-scoped repository access.
- [ ] 02.06 Add composite tenant foreign keys where relationships cross store-owned tables.
- [ ] 02.07 Test self-promotion denial, buyer/admin separation and cross-store record concealment.

**Gate:** Store membership and platform administration are independent, enforced backend boundaries.

## 03 — Stores, membership and appearance

- [ ] 03.01 Create a draft store and its active owner membership atomically; defer settings, wallet and provider setup (implementation added; API tests await PHP 8.5).
- [ ] 03.02 Implement current-user memberships and server-returned store permissions.
- [ ] 03.03 Implement private store settings and public profile queries with stable unique slugs.
- [ ] 03.04 Implement member invitations, role changes, removal and audited ownership transfer.
- [ ] 03.05 Persist supported theme templates and palettes; only the actual owner may change appearance.
- [ ] 03.06 Enforce last-owner protection and inactive-member denial when managing stores.
- [ ] 03.07 Test that managers and buyers cannot edit themes or another store's private settings.

**Gate:** A real owner can create/manage a store; unauthorized accounts cannot customize it.

## 04 — Media and Cloudflare R2

- [x] 04.01 Implement the storage abstraction and environment-based R2 configuration.
- [x] 04.02 Implement authorized signed uploads with size, type and object-key constraints. (The API issues HMAC grants over server-generated object keys, exact byte count, visibility, MIME type, and expiry. The Cloudflare upload gateway validates the grant and complete body before writing to R2.)
- [x] 04.03 Validate completion before attaching store media; expose a reusable contract for later product/message attachments. (Store covers attach only after verified completion; `MediaFileRepositoryInterface::findAttachableMediaFiles` provides owner-, purpose-, visibility-, and status-scoped associations for product images and future message attachments.)
- [x] 04.04 Separate public catalogue images from private verification/support evidence. (Public and private uploads use distinct R2 bucket bindings; authorized private access and verification-review access are covered by API tests.)
- [x] 04.05 Add failed-upload/orphan cleanup and authorized media replacement/removal. (Expired temporary-object cleanup is scheduled; product draft image replacement, owner-only removal of unattached public store media, and removal of unsubmitted/rejected private evidence with retained review history are implemented.)
- [x] 04.06 Test ownership, invalid completion, private access and duplicate completion requests. (API tests cover uploader/owner access, cross-owner denial, invalid size/type completion, private evidence access and idempotent repeated completion.)
- [x] 04.07 Implement private store-verification evidence submission and review state with authorization tests. (Owner submissions, permission-scoped review/access, audited permission grants, and terminal review decisions are implemented and passed GitHub CI.)

**Gate:** Store cover uploads and the reusable media pipeline work; private evidence stays private.

## 05 — Catalogue, variants and inventory

- [x] 05.01 Implement categories, brands and attributes needed by the current catalogue. (Public reads, audited taxonomy create/update with `catalogue.manage`, category hierarchy, deactivation and product attribute values are implemented.)
- [x] 05.02 Implement scoped product creation and updates with integer minor-unit prices. (Draft create/update includes price, attributes, category/brand changes and image replacement; publish lifecycle is implemented separately.)
- [x] 05.03 Implement store-scoped unique product slugs, collision suffixes and rename redirects. (Implemented for product drafts.)
- [x] 05.04 Implement variants, media ordering, collections and publish/unpublish commands. (Default and custom draft variant creation/update/archive, ordered image replacement, owner-scoped collection create/list/update, publish/unpublish and archive commands are implemented; public catalogue queries filter by published collections.)
- [x] 05.05 Implement inventory quantities and append-only stock adjustments with reasons. (Initial quantities, draft adjustments, owner-authorized adjustments, immutable stock movements and private exact-quantity inventory reads are implemented.)
- [x] 05.06 Implement concurrency-safe reservation, consumption, release and expiry of stock. (Locking/idempotent reservation, consumption, release and scheduled expiry commands are implemented; a PostgreSQL process-race test proves competing reservations cannot oversell.)
- [x] 05.07 Preserve historical order references when products or variants are archived. (Archive commands change status without deleting product or variant rows, preserving their IDs for later order references; catalogue API tests verify archived rows and variant-linked inventory remain.)
- [x] 05.08 Test overselling, negative stock, unauthorized publication and cross-store variants. (GitHub API tests cover reservation oversell prevention, negative quantity rejection, publication authorization, and cross-store variants/media.)

**Gate:** Published products have valid variants, stock and images without leaking private inventory.

## 06 — Public discovery, search and SEO data

- [ ] 06.01 Public store/product reads, filters and sorting exist; complete public product pagination remains open.
- [x] 06.02 Implement categories, home sections and deals using backend eligibility rules.
- [x] 06.03 Implement search suggestions with real thumbnails and optional store scoping.
- [ ] 06.04 Exclude unpublished/restricted records and keep sponsored results labelled and distinct.
- [x] 06.05 Implement `/discovery/index` for the complete eligible catalogue, not trending samples.
- [ ] 06.06 Return canonical slugs, covers, photos, prices and rating data for automatic SEO previews.
- [ ] 06.07 Plan/test sitemap sharding before 50,000 URLs and correct removed/renamed-record handling.

**Gate:** Public discovery returns eligible catalogue and SEO data without store-specific preview assets.

## 07 — Wallets and the immutable ledger

- [ ] 07.01 Create wallets, ledger accounts, transactions and entries with currency/tenant constraints.
- [ ] 07.02 Provision each store's ledger accounts idempotently, including existing stores.
- [ ] 07.03 Implement balanced `postLedgerTransaction` through Wallets only.
- [ ] 07.04 Enforce immutable financial records; corrections use linked reversal postings.
- [ ] 07.05 Implement ledger-derived locked, withdrawable, dispute and payout-reservation read models.
- [ ] 07.06 Add transaction locking and financial-operation idempotency enforcement.
- [ ] 07.07 Test unbalanced postings, currency mismatch, duplicate posting and concurrent debit protection.

**Gate:** No service can directly edit balances or insert its own ledger entries.

## 08 — Carts, checkout and orders

- [ ] 08.01 Implement persistent carts grouped by store, variant quantities and own-cart authorization.
- [x] 08.02 Keep `/carts` server pricing distinct from paid-order creation and persistent cart mutations.
- [ ] 08.03 Implement shipping options and server-calculated delivery quotes with address snapshots.
- [ ] 08.04 Implement single-store checkout with server prices, stock reservation and atomic order creation.
- [ ] 08.05 Persist immutable item/price snapshots and order state-transition history.
- [ ] 08.06 Implement own-order/store-order reads, unpaid-order expiry and policy-controlled cancellation.
- [ ] 08.07 Test mixed-store rejection, price tampering, expired quotes and same-key/different-payload conflicts.
- [ ] 08.08 Test simultaneous checkout, failed-transaction rollback and reservation release.

**Gate:** Checkout creates one unpaid order for one store, safely and idempotently.

## 09 — BACHs Connect payments and verification

Use the existing adapters and [payment architecture](payments/payment-architecture.md).
See [seller onboarding and verification](payments/seller-onboarding.md) for provider behavior, blockers, and sequencing.
Recheck official provider documentation before changing provider requests or fields.

- [ ] 09.01 Persist connected-account IDs, capabilities and hosted onboarding; Kobbi covers losses and never stores BVN/card data.
- [ ] 09.02 Enforce manual payouts and verified store eligibility before accepting payment.
- [ ] 09.03 Initialize direct charges with `X-Account-Id`, `platform_fee` and stable idempotency keys.
- [ ] 09.04 Expose recorded payment status; initialization and client redirects never credit wallets.
- [ ] 09.05 Mount the webhook route; verify signatures/raw bodies and durably deduplicate events before acknowledgement.
- [ ] 09.06 Process verified events after commit; verify account, reference, currency, amount and provider status.
- [ ] 09.07 Post verified proceeds to locked ledger accounts and create the held escrow record atomically.
- [ ] 09.08 Record provider-reported processing fees and recover fees paid by Kobbi from the store.
- [ ] 09.09 Reconcile uncertain outcomes, unordered events, underpayments and unsettled funds without double charging.
- [ ] 09.10 Test forged/duplicate events, queue retries and one ledger posting per verified payment.

**Gate:** Only verified payments move money; fees are store-borne and conversion stays in `BachsAmountConverter`.

## 10 — Fulfilment, receipts, escrow and settlements

- [ ] 10.01 Implement authorized seller fulfilment transitions, deliveries and tracking history.
- [ ] 10.02 Implement buyer receipt confirmation with ownership checks and idempotency.
- [ ] 10.03 Implement dispute/risk-hold lookups and enforce delivery/receipt policy, settled fees and release eligibility.
- [ ] 10.04 Move eligible net proceeds from locked to withdrawable through Wallets commands.
- [ ] 10.05 Implement ledger-backed settlement statements without replacing ledger records.
- [ ] 10.06 Keep automatic receipt confirmation off until explicitly approved and tested.
- [ ] 10.07 Test repeated confirmations, premature release, seller-only delivery claims and open disputes.

**Gate:** A paid order can be delivered and buyer-confirmed; only eligible funds become withdrawable.

## 11 — Disputes, refunds, withdrawals and reconciliation

- [ ] 11.01 Implement buyer disputes/evidence and financial holds that prevent escrow release.
- [ ] 11.02 Implement authorized resolutions, partial/full refunds and linked ledger corrections.
- [ ] 11.03 Reuse store-account refunds and platform-to-store commission funding; processing fees remain store-borne.
- [ ] 11.04 Implement withdrawals with finance permission, verified destination, risk limits and locked-account checks.
- [ ] 11.05 Reserve withdrawable funds atomically; reconcile payout success/failure before completion or reversal.
- [ ] 11.06 Implement reconciliation records and operator queues for financial mismatches and uncertain outcomes.
- [ ] 11.07 Test refund/release/payout races, provider retries and concurrent withdrawals; locked funds cannot be spent.

**Gate:** Complete payment, release, refund and payout lifecycles reconcile to immutable ledger records.

## 12 — Notifications, activity and real-time communication

- [ ] 12.01 Implement persisted notifications, own read state and reliable queued delivery.
- [ ] 12.02 Record meaningful account/commerce activity without passwords, tokens or private request bodies.
- [ ] 12.03 Implement participant-scoped conversations and unique buyer/store thread creation/reuse.
- [ ] 12.04 Persist messages with authenticated sender ID, immutable name/role snapshot and monotonic sequence.
- [ ] 12.05 Enforce send idempotency and publish only after commit; implement cursor history and reconnect replay.
- [ ] 12.06 Implement authenticated private broadcasting and separate persisted/delivered/read state.
- [ ] 12.07 Implement staff assignment, internal notes, store support and escalation to superadmin.
- [ ] 12.08 Add blocking/reporting, contact limits, private attachments and membership-revocation handling.
- [ ] 12.09 Test named staff replies, cross-user/store/channel isolation, duplicate sends and restart recovery.

**Gate:** Buyers, stores and authorized staff communicate durably; private notes and evidence stay private.

## 13 — Buyer, store, admin and superadmin dashboards

- [ ] 13.01 Implement buyer overview/history from owned orders, saved products, notifications and activity.
- [ ] 13.02 Implement store dashboards with backend-calculated metrics and permission-scoped sections.
- [ ] 13.03 Implement admin inspection, verification/moderation/support queues and read-only finance views.
- [ ] 13.04 Implement superadmin-only normal-admin invitations/creation and selected permission grants.
- [ ] 13.05 Audit grants/restrictions; require recent strong authentication and protect the last superadmin.
- [ ] 13.06 Implement audited user/store restrictions and allowlisted non-secret platform settings.
- [ ] 13.07 Return allowed actions from the backend; do not trust client role selectors or URL parameters.
- [ ] 13.08 Test every role's allowed/denied actions, scoped totals and historical named audit records.

**Gate:** Dashboard APIs return real read models and deny privilege escalation by buyers and normal admins.

## 14 — Remaining marketplace functionality

- [ ] 14.01 Implement wishlists, optional preference-controlled recently viewed history and comparisons.
- [ ] 14.02 Implement verified-purchase reviews, rating aggregates and moderated product questions/answers.
- [ ] 14.03 Implement approved discount/coupon rules with server-calculated totals and redemption limits.
- [ ] 14.04 Implement ranking/recommendation inputs without mixing sponsored and organic placement.
- [ ] 14.05 Test review eligibility, coupon races, restricted records and cross-currency totals.

**Gate:** Enabled marketplace features have real rules and APIs; unsupported features remain explicitly disabled.

## 15 — Integration, staging and release

- [ ] 15.01 Connect remaining catalogue, commerce, dashboard and chat adapters to APIs; test empty/loading/denied/unavailable states.
- [ ] 15.02 Exercise a real-account store setup → checkout → payment → delivery → receipt → withdrawal flow.
- [ ] 15.03 Exercise refund/dispute flows and named buyer/store/admin/superadmin support conversations.
- [ ] 15.04 Run PostgreSQL concurrency tests and provider-faked tests; use sandbox only in explicit staging checks.
- [ ] 15.05 Configure workers, scheduler, private broadcasting, retry alerts and reconciliation monitoring.
- [ ] 15.06 Verify HTTPS/CORS/CSRF, private-media access, backups/restores, retention and migration rollback plans.
- [ ] 15.07 Pass GitHub API/web/mobile/structure/diagram checks and download a verified standalone test APK.
- [ ] 15.08 Confirm BACHs production onboarding, webhook configuration, manual payouts and approved operational policies.

**Gate:** No mock fallback or invented success; staging evidence proves the complete supported commerce lifecycle.

## 16 — Optional SaaS expansion after the core works

- [ ] 16.01 Approve paid store plans and entitlements before introducing subscription billing.
- [ ] 16.02 Implement approved billing, invoices, renewal failures, cancellation and backend plan enforcement.
- [ ] 16.03 Implement custom-domain verification, routing and TLS without weakening store isolation.
- [ ] 16.04 Implement funded/moderated advertising, attribution and store analytics.
- [ ] 16.05 Define limits/support policies and test subscription/domain/advertising edge cases.

## Reference documents

- [API implementation inventory](api/backend-api-inventory.md) and [API conventions](api/api-overview.md).
- [Service boundaries](architecture/service-boundaries.md) and [CQRS conventions](architecture/cqrs-conventions.md).
- [Tenant isolation](architecture/tenancy-architecture.md) and [database constraints](database/database-architecture.md).
- [Payments](payments/payment-architecture.md), [ledger](payments/wallet-and-ledger.md) and [escrow](payments/escrow-and-settlement.md).
- [Communication/administration](architecture/communication-architecture.md) and [required API tests](../apps/api/tests/index.md).

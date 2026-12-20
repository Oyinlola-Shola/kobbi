# Backend API inventory for the storefront and dashboards

All paths below are relative to `/api/v1`, except `/sanctum/csrf-cookie`.
This inventory distinguishes registered endpoints from proposed endpoints.
Registered API routes are declared in `apps/api/routes/api.php`; the CSRF
bootstrap is declared in `apps/api/routes/web.php`. Catalogue interfaces also
exist in `packages/api-contracts`, but client contracts do not prove server
implementation.
See [Dashboard plan](../design/dashboard-plan.md) for sequencing and
[API overview](api-overview.md) for envelopes and financial invariants.

## Existing authentication and account API

| Method | Path | Consumer |
| --- | --- | --- |
| GET | `/sanctum/csrf-cookie` | Web cookie authentication bootstrap, outside `/api/v1` |
| POST | `/auth/register` | Web/mobile registration; does not sign in |
| POST | `/auth/login` | Web session sign-in |
| POST | `/auth/token` | Mobile sign-in; token stored securely on device |
| POST | `/auth/logout` | Revoke current session/token |
| GET | `/users/me` | Current account |
| PATCH | `/users/me` | Own name/email; rejects client roles, permissions and verification state |
| GET, POST | `/users/me/addresses` | Own cursor-paginated delivery addresses and creation |
| PATCH, DELETE | `/users/me/addresses/{addressId}` | Own partial address update/removal; other accounts' records return 404 |
| GET, PATCH | `/users/me/preferences` | Own language, display theme and notification preferences |
| POST | `/auth/password/reset/request`, `/auth/password/reset` | Password recovery |
| POST | `/auth/password/change` | Authenticated password change |
| POST | `/auth/email/verification/request`, `/auth/email/verification` | Email verification |
| GET | `/auth/devices` | Sessions/tokens |
| DELETE | `/auth/devices/{type}/{id}` | Revoke a session or token |
| POST | `/auth/authenticator/setup`, `/auth/authenticator/confirm` | Authenticator enrollment |
| DELETE | `/auth/authenticator` | Disable authenticator |
| GET | `/auth/passkeys` | Registered passkeys |
| POST | `/auth/passkeys/registration/options`, `/auth/passkeys/registration` | Passkey registration |
| DELETE | `/auth/passkeys/{id}` | Passkey removal |
| POST | `/auth/passkeys/login/{mode}/options`, `/auth/passkeys/login/{mode}` | Session/token passkey login |

Existing APIs still need integration testing against each actual client.
Mobile currently needs a real HTTP auth adapter, secure token storage, API
origin configuration and a supported Turnstile challenge flow.

Account contracts are in `packages/api-contracts/src/userAccount.ts`.
Address lists accept `perPage` (1–100) and validated opaque `cursor` values;
pagination is returned in `meta.pagination`. Country codes are normalized to
two uppercase letters; shipping eligibility is decided by the future shipping service.
Preference reads do not create records. Defaults are `en`, `system` and enabled
email/push notifications; partial writes preserve omitted fields, including false values.
Preferences store choices only: translation and notification delivery remain separate
implementation tasks. They must not suppress security/account-recovery messages.
Changing profile email clears verification and pending account links.

## Storefront reads required by existing mock screens

These paths follow the existing `catalogEndpoints` contract.

| Method | Path | Response purpose |
| --- | --- | --- |
| GET | `/discovery/categories` | Category navigation |
| GET | `/discovery/home` | Hero, stores, rails, spotlight and collections |
| GET | `/discovery/feed` | Cursor-paginated eligible products ranked by server-side follows and opted-in search activity |
| GET | `/discovery/index` | Complete public catalogue sitemap index: `CatalogIndex`, not homepage samples |
| GET | `/discovery/categories/{categorySlug}` | Category landing data |
| GET | `/discovery/deals` | Discounted product summaries |
| GET | `/search/suggestions?q=&store=` | Search suggestions, optional store scope |
| GET | `/stores/{storeSlug}` | Public store profile and appearance |
| GET | `/stores/{storeSlug}/products` | Filtered/sorted product summaries |
| GET | `/stores/{storeSlug}/products/{productSlug}` | Product detail, variants and related products |
| POST | `/stores/{storeSlug}/conversations` | Start or reopen the authenticated customer's store conversation |
| POST | `/carts` | Server-priced store carts from submitted product identifiers/quantities |
| GET | `/seller/stores/{storeSlug}/appearance` | Owner-authorized editor access and current theme |
| PUT | `/seller/stores/{storeSlug}/appearance` | Owner-authorized appearance update |

`GET /discovery/categories` returns active categories ordered by name with IDs,
parent references, slugs, and category links. Images and presentation colors
remain client presentation data until category media and appearance are modeled
in the API.

Keep the catalogue cart-pricing request distinct from persistent cart commands.
Price requests do not create paid orders. Public slug identifiers are unique
within their store; private operations resolve to UUIDs and store-scoped records.

The public index returns every eligible store slug, store/product slug pair and
category slug. It excludes private or unpublished records. Its typed HTTP adapter
rejects malformed responses and never substitutes mocks. This endpoint is required,
not yet registered. Beyond 50,000 URLs, add sitemap shards; do not truncate inventory.
The feed endpoint and persistent store-follow/search-preference APIs do not yet exist.
The mobile demo ranks fixture products in memory; it never reads private chats or audio.
Production ranking must enforce visibility and consent, include clear controls, stable
pagination and explicit sponsored labeling, and must not expose another user's signals.

## Buyer dashboard and purchase APIs to implement

The paths in this and the following sections are proposed, unless an existing
catalogue/authentication endpoint is explicitly referenced.

| Method | Path | Minimum behavior |
| --- | --- | --- |
| GET | `/users/me/dashboard` | Server-shaped overview, sections and allowed actions |
| GET, POST | `/users/me/wishlist` | List/save products |
| DELETE | `/users/me/wishlist/{productId}` | Remove a saved product |
| GET | `/users/me/carts` | Persistent carts grouped by store |
| POST | `/carts/{storeId}/items` | Add a product variant to that store's cart |
| PATCH, DELETE | `/carts/{cartId}/items/{itemId}` | Quantity update/removal |
| GET | `/carts/{cartId}/delivery-options` | Eligible delivery quotes |
| POST | `/checkout` | Create one single-store order with server prices |
| GET | `/orders`, `/orders/{orderId}` | Own paginated orders and detail |
| POST | `/orders/{orderId}/cancellation` | Cancel only when server policy permits |
| POST | `/orders/{orderId}/payments` | Initialize payment; never update balances |
| GET | `/payments/{paymentId}` | Read recorded verified payment status |
| GET | `/orders/{orderId}/tracking` | Delivery events |
| POST | `/orders/{orderId}/receipt-confirmation` | Buyer receipt; may trigger escrow release |
| GET, POST | `/orders/{orderId}/disputes` | Own disputes and evidence submission |
| GET | `/orders/{orderId}/refunds` | Refund state |
| POST | `/products/{productId}/reviews` | Verified-purchase review |
| GET | `/notifications` | Paginated notifications |
| PATCH | `/notifications/{notificationId}` | Mark own notification read |

## Store dashboard APIs to implement

Implemented foundation only: authenticated `POST /stores` creates a draft store
and active owner membership atomically; `GET /users/me/stores` lists only active
owner memberships. Neither route publishes a store or enables selling.

Use store UUIDs for private resource routes. Public seller dashboard entry
uses a slug for consistency with the existing appearance editor.
The backend resolves that slug before applying tenancy and authorization.

| Method | Path | Required boundary |
| --- | --- | --- |
| GET | `/users/me/stores` | Own active memberships and server-returned permissions |
| POST | `/stores` | Create store and owner membership in one transaction |
| GET | `/seller/stores/{storeSlug}/dashboard` | Authorized overview and allowed sections |
| GET, PATCH | `/stores/{storeId}/settings` | Settings permissions |
| GET, POST | `/stores/{storeId}/verification` | Owner/authorized verification workflow |
| GET, POST | `/stores/{storeId}/verification/evidence` | Owner reads status or submits completed private media |
| DELETE | `/stores/{storeId}/verification/evidence/{mediaFileId}` | Owner removes unsubmitted or rejected private evidence; pending and approved evidence is retained |
| GET, POST | `/stores/{storeId}/products` | Catalogue permissions |
| GET, PATCH, DELETE | `/stores/{storeId}/products/{productId}` | Scoped product lifecycle; do not erase historical order data |
| POST | `/stores/{storeId}/products/{productId}/publication` | Authorized publish/unpublish |
| GET, POST | `/stores/{storeId}/products/{productId}/variants` | Scoped variants |
| PATCH, DELETE | `/stores/{storeId}/products/{productId}/variants/{variantId}` | Scoped variant lifecycle |
| GET, POST | `/stores/{storeId}/collections` | Scoped collections |
| PATCH, DELETE | `/stores/{storeId}/collections/{collectionId}` | Collection maintenance |
| GET | `/stores/{storeId}/inventory` | Exact private stock, pagination |
| POST | `/stores/{storeId}/inventory/{variantId}/adjustments` | Stock change with reason and append-only movement |
| GET | `/stores/{storeId}/stock-movements` | Read-only movement history |
| GET | `/stores/{storeId}/orders`, `/stores/{storeId}/orders/{orderId}` | Store-owned orders |
| POST | `/stores/{storeId}/orders/{orderId}/fulfilment` | Validated state transition |
| GET, POST | `/stores/{storeId}/deliveries` | Shipping/fulfilment workflow |
| GET, PUT | `/stores/{storeId}/shipping-options` | Authorized delivery configuration |
| GET | `/stores/{storeId}/wallet` | Ledger-derived locked/withdrawable balances |
| GET | `/stores/{storeId}/wallet/transactions` | Read-only ledger-backed history |
| GET, POST | `/stores/{storeId}/withdrawals` | Finance permission; unlocked funds only |
| GET | `/stores/{storeId}/settlements` | Settlement history |
| GET | `/stores/{storeId}/virtual-accounts` | Mask account details according to permissions |
| POST | `/stores/{storeId}/orders/{orderId}/refunds` | Authorized refund command and idempotency |
| GET, POST | `/stores/{storeId}/members` | Members management |
| PATCH, DELETE | `/stores/{storeId}/members/{memberId}` | Role/status change and removal |
| GET | `/stores/{storeId}/roles` | Assignable roles and permissions |

Theme updates remain owner-only; `settings.manage` does not grant this right.
All other store operations use the established store permission conventions.

## Platform administration APIs to implement

Admin permissions are separate from store memberships. Design and enforce
the platform permission matrix before enabling any real administration route.

| Method | Path | Minimum behavior |
| --- | --- | --- |
| GET | `/administration/dashboard` | Authorized queues, exceptions and allowed sections |
| GET | `/administration/users`, `/administration/users/{userId}` | Paginated/searchable account inspection |
| POST | `/administration/users/{userId}/restrictions` | Audited restriction with reason |
| GET | `/administration/stores`, `/administration/stores/{storeId}` | Store inspection |
| POST | `/administration/stores/{storeId}/restrictions` | Audited suspension/restriction |
| GET | `/administration/verifications` | Verification review queue |
| POST | `/administration/verifications/{verificationId}/decision` | Reasoned approve/reject |
| POST | `/administration/administrators/{administratorId}/permissions` | Superadmin grants an allowlisted permission with an audit reason |
| POST | `/administration/catalogue/taxonomy` | `catalogue.manage` creates an audited category, brand or product attribute |
| PATCH | `/administration/catalogue/taxonomy/{type}/{taxonomyId}` | `catalogue.manage` renames or deactivates a definition without removing historical product references |
| GET | `/administration/moderation/reports` | Moderation queue |
| POST | `/administration/moderation/reports/{reportId}/decision` | Authorized, audited outcome |
| GET | `/administration/disputes`, `/administration/disputes/{disputeId}` | Evidence and history |
| POST | `/administration/disputes/{disputeId}/resolution` | Domain command; no direct balance editing |
| GET | `/administration/reconciliation` | Payment/ledger reconciliation exceptions |
| GET | `/administration/withdrawals`, `/administration/settlements` | Finance review queues |
| GET | `/administration/ledger/transactions` | Read-only auditable ledger |
| GET | `/administration/audit-logs` | Filtered append-only audit history |
| GET, PATCH | `/administration/settings` | Allowlisted non-secret settings, audit on change |
| GET | `/administration/access` | Current platform role, capabilities and grantable permissions |
| GET, POST | `/administration/administrators` | Superadmin-only list and normal-admin creation/invitation |

Normal administrators never receive administrator-management rights. Verification reviewers receive private signed access only to evidence linked to a submission.
Role and sender identity come from authentication, not a client role selector.

## Activity, support and real-time messaging APIs to implement

| Method | Path | Minimum behavior |
| --- | --- | --- |
| GET | `/users/me/activity` | Own meaningful actions, cursor pagination, no secrets |
| GET, POST | `/conversations` | Accessible buyer-store and platform-support conversations |
| GET | `/conversations/{conversationId}/messages` | Named immutable senders, sequence cursor |
| POST | `/conversations/{conversationId}/messages` | Auth-derived sender, client send identifier, persist before publish |
| PUT | `/conversations/{conversationId}/read-cursor` | Monotonic participant read cursor |
| POST | `/conversations/{conversationId}/reports` | Authorized report/block workflow |
| GET | `/administration/support` | Permission-scoped support queue |
| PUT | `/administration/support/{conversationId}/assignment` | Staff assignment, preserve prior reply authors |
| POST | `/administration/support/{conversationId}/escalation` | Audited escalation to superadmin |
| PUT | `/administration/support/{conversationId}/status` | Audited open/resolved/closed transition |
| POST | `/administration/support/{conversationId}/notes` | Staff-only internal notes |

Private broadcasting authorization is an additional transport endpoint; its
mounted path is configured by Laravel rather than assumed to be `/api/v1`.
Use authenticated private channels and reconnect replay, not public room names.
See [Communication architecture](../architecture/communication-architecture.md)
for membership checks, named authors, idempotency and audit requirements.

See [platform integrations, later APIs and guarantees](backend-api-integrations-and-guarantees.md) for the remaining integration and response guarantees.

## Route, migration and implementation comparison

Compared against source at commit `d7cbbb387193c6e5151993c47a6439ea50fdf4b3`
on 2026-12-15. The route source, controller actions, service commands/queries,
repository contracts/implementations, migrations and focused API tests were
inspected. The matching [GitHub CI run](https://github.com/Oyinlola-Shola/kobbi/actions/runs/49561560852)
passed its API and repository validation jobs. This is a source comparison;
it does not claim endpoints absent from the route file are available.

| Inventory area | Registered and implemented now | Schema evidence | Not registered or remaining scope |
| --- | --- | --- | --- |
| Authentication and account | Authentication, password/email recovery, devices, authenticator, passkeys, `/users/me`, profile, own addresses and preferences | `identity/` migrations, users and Sanctum tokens | Client end-to-end coverage and the listed mobile auth adapter work remain; route registration alone is not client integration proof |
| Public catalogue | `/catalogue/categories`, `/catalogue/brands`, `/catalogue/attributes`, `/stores/{storeSlug}/products` | `catalogue/`, `stores/`, `inventory/` migrations | `/discovery/*`, search, public store profile and product detail routes are absent |
| Store and catalogue management | Store creation/listing; product drafts, variants, publication/archive; collections; inventory reads/adjustments; verification and evidence; onboarding links | `stores/`, `catalogue/`, `inventory/`, `media/` migrations | Registered draft paths use `/products/drafts`; variant paths are nested below drafts for lifecycle operations. Inventory history route and the broader dashboard APIs are absent |
| Media | Upload grant, completion, private media access, store media removal and verification evidence submission/removal/review | `media/` and store verification migrations | Media upload routes are registered but absent from the older endpoint tables above; the API service tests cover upload, removal and private evidence authorization |
| Platform administration | Verification queue/decision, administrator permission grant and catalogue taxonomy create/update | `administration/` and `catalogue/` migrations | Admin dashboard, user/store management, moderation, disputes, finance, audit logs and settings routes are absent |
| Buyer commerce and finance | No buyer cart, checkout, order, payment, wallet or withdrawal routes | No commerce/order/ledger migrations are present | Buyer dashboard, wishlist, persistent carts, checkout, orders, payments, ledger, escrow, refunds, withdrawals and settlements remain unimplemented |
| Messaging and support | No conversation, message or support routes | No messaging/support migrations are present | Conversation, activity, support and real-time APIs remain unimplemented |

The service tree contains implemented commands and queries for media, stores,
verification, products, variants, collections, taxonomy, inventory and the
listed account domains. Other service folders currently contain only directory
markers, so they are not evidence of completed features. Inventory reservation,
release, expiry and paid-order consumption commands and concurrency tests exist,
but no checkout or order workflow calls them yet. Product lifecycle currently
archives records; historical order references cannot be evaluated until order
records exist.

The currently registered store-product read is a filtered public product list;
it is not the inventory's unregistered product detail contract. The inventory's
store dashboard table describes intended resource paths, while the current
implementation uses draft-specific product paths and the actions listed above.
Use the registered routes and service contracts as the source of truth when
implementing the next roadmap item, and update this comparison when routes or
schema change.

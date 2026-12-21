# API overview

Base path: `/api/v1`. All endpoints return JSON. Routes are defined in `apps/api/routes/api.php`, grouped by business domain. Controllers live in `app/Controllers/Api/V1/<Domain>/`.

## Conventions

| Topic | Rule |
| --- | --- |
| Versioning | URL prefix `/api/v1`. Breaking changes require `/api/v2`. |
| Identifiers | UUID strings |
| Money | `{ "amountMinor": 125000, "currency": "NGN" }`. Integers only; never floats. |
| Timestamps | ISO 8601 UTC |
| Success envelope | `{ "data": ... }`, plus `{ "meta": { pagination } }` for lists |
| Application error envelope | `{ "error": { "code": "STRING_CODE", "message": "...", "details": {} } }` for `KobbiApplicationException` |
| Validation response | Laravel JSON validation shape: `{ "message": "...", "errors": { "field": ["..."] } }` with HTTP `422` |
| Pagination | Cursor pagination for feeds, page pagination for dashboards |
| Idempotency | `Idempotency-Key` header **required** on checkout, payment initialization, withdrawal requests, campaign payments, and refunds |
| Authentication | Sanctum: SPA cookies for the web, bearer tokens for mobile |
| Rate limits | Named limiters per group (authentication, checkout, webhooks, advertising events) |

## Status codes

`200` read or update · `201` created · `202` accepted · `204` no content · `401` unauthenticated · `403` authenticated but not permitted · `404` not found, also used for records in another store · `409` conflict (stock, state transition, idempotency key reused with a different payload) · `422` validation or business-rule rejection · `429` rate limited. · `5xx` server/provider failure.

Use the same status and response meaning across API domains:

| Status | Meaning and response |
| --- | --- |
| `401` | Authentication is missing, expired or revoked. Return a generic authentication message and never reveal account existence. |
| `403` | The caller is authenticated but lacks permission for the requested action. |
| `404` | The record does not exist or belongs to another store/account. Keep those cases indistinguishable. |
| `409` | The requested state transition or idempotency replay conflicts with current state. Include a stable application error code when a domain exception is raised. |
| `422` | Invalid fields use Laravel's `message` and `errors` shape; business-rule exceptions use the typed `error` envelope. |
| `429` | Rate limit exceeded. Preserve `Retry-After` when provided by Laravel's limiter. |
| `5xx` | Temporary application/provider failure. Clients may retry safe reads and commands protected by idempotency; honor `Retry-After` when present. |

Do not make a blanket retry of non-idempotent state-changing requests. Provider timeouts may have uncertain outcomes; reconcile by the stable operation key. Keep application error codes synchronized between `App\Errors\ApplicationErrorCode` and `applicationErrorCodes` in `@kobbi/api-contracts`.

## Endpoint groups

Groups marked implemented or partially implemented below have registered routes
and are backed by the layers described in the route inventory. Other groups
remain proposed contracts until their routes, persistence, authorization and
feature coverage exist. See [Dashboard and launch-readiness
plan](../design/dashboard-plan.md) for implementation order and production
acceptance gates.
The [Backend API inventory](backend-api-inventory.md) lists the required
buyer, seller, administration and integration operations.

| Group | Prefix | Implementation status and notes |
| --- | --- | --- |
| Authentication | `/auth` | **Implemented:** registration, session/token login, logout, email verification, password reset/change, device/token management, authenticator and passkey management. Registration, password/token login and passkey login require Turnstile. Auth actions are rate limited. |
| Users | `/users/me` | **Partially implemented:** own profile, addresses, preferences and wishlist; no dashboard or activity routes. Wishlist reads and writes are scoped to the authenticated user and only include publicly eligible products. |
| Public marketplace | `/discovery`, `/search`, `/products`, `/stores`, `/categories`, `/collections`, `/deals` | **Partially implemented:** public product listing and detail, and store product listings. Only published products from published stores are returned; organic results have `isSponsored: false`. Search supports a bounded `q` parameter over product names and descriptions. Search suggestions include visible products, stores and categories, with optional store scope. Category listing, paginated category product pages and the complete catalogue index are available. The discovery feed returns published products in chronological order with cursor pagination. Public deals at `/deals` and `/discovery/deals` require a comparison price above the current price. Personalized ranking, curated category content and sponsored ranking remain pending. Published collection listing and detail are available for published stores; sellers manage collections through store-scoped routes. |
| Store management | `/stores/{storeId}` | **Partially implemented:** create draft store with a unique public slug, read/update its name through settings permission, manage owner-only appearance, and read/start seller verification onboarding. Settings include a public description, support email and store timezone. Publication state remains server-controlled. |
| Store members | `/stores/{storeId}/members` | **Partially implemented:** `GET` lists members, `POST` sends a staff invitation, `POST .../invitations/accept` accepts it, `PATCH` changes staff roles, and `DELETE` deactivates members behind `members.manage`. Role grants cannot exceed the actor's own permissions; owners are protected. Store roles can be listed, created, updated and deleted; system roles and roles used by members or pending invitations are protected. Invitation acceptance requires the authenticated account to have a verified matching email. |
| Media uploads | `/stores/{storeId}/media/uploads` | **Partially implemented:** authenticated store members with `products.manage` can request a signed product-image upload and complete it after server-side object size and content-type verification. Uploads are limited to JPEG, PNG and WebP, up to 8 MiB. Private media access and image processing are not implemented. |
| Products | `/stores/{storeId}/products` | **Partially implemented:** list, create and edit store-scoped drafts with `products.manage`. Draft image attachment accepts verified store-owned media IDs. Drafts accept an optional `compareAtMinor` above the current price for public deals. Publication and archiving are supported; publication requires a positive price and an uploaded image. Draft variants can be created, renamed and archived when stock is zero. |
| Inventory | `/stores/{storeId}/inventory` | **Partially implemented:** permission checked stock listing and adjustments with row locks and recorded movements. Checkout reservations and store-scoped stock movement history are available. A scheduled task cancels expired orders without a payment transaction and releases their reservations. |
| Carts | `/carts` | **Partially implemented:** authenticated users can list store-specific carts, set item quantities and remove items. Prices and stock checks are server controlled. Checkout reserves stock; automatic unclaimed orders expire on a configurable schedule. Store shipping options can be managed through permission-checked GET and PUT routes. |
| Checkout | `/checkout` | **Partially implemented:** creates one pending-payment order from a buyer-owned cart with an idempotency key, server-priced shipping, address snapshots and stock reservations. Payment initialization is available separately; unclaimed orders expire on a configurable schedule. |
| Orders | `/orders` (buyer), `/stores/{storeId}/orders` (seller) | **Partially implemented:** buyer listing, detail and unpaid cancellation with reservation release. Store order listing and detail require `orders.view` and are scoped to the store. Verified payment reconciliation transitions paid orders and consumes reserved stock. |
| Payments | `/payments` | **Partially implemented:** authenticated buyers can initialize a payment for their pending order and query its local status. Initialization checks connected-account controls and manual payouts, snapshots commission, and reuses a durable provider idempotency reference. Signed webhook reconciliation verifies transactions with the provider before recording escrow. Scheduled recovery verifies platform-paid processing fees and waits for a paid store-to-platform transfer before recording the fee. Live provider acceptance remains unverified. |
| Payment webhooks | `/webhooks/payments/bachs` | **Partially implemented:** rate-limited ingress verifies the signature and stores encrypted, deduplicated events. The scheduled worker verifies successful collections with the provider and records escrow; failed processing is deferred. |
| Virtual accounts | `/stores/{storeId}/virtual-accounts` | **Implemented:** finance viewers can read the account with a masked number. Finance managers can provision and view the full number. Responses use no-store caching. |
| Wallets | `/stores/{storeId}/wallet` | **Partially implemented:** finance viewers can read ledger-derived balances and history. |
| Withdrawals | `/stores/{storeId}/withdrawals` | **Partially implemented:** finance withdrawers can request and list withdrawals. Approved destinations, idempotency, configured limits and withdrawable ledger balances are checked. Requests reserve funds. A scheduled worker can execute and reconcile payouts when explicitly enabled, reserving a configured fee allowance and returning unused funds after completion. Failed or over-budget payouts require review. |
| Deliveries | `/stores/{storeId}/deliveries`, `/orders/{orderId}/tracking` | **Partially implemented:** authorized sellers record shipments for paid orders; buyers can read their own tracking. |
| Order receipts | `/orders/{orderId}/receipt-confirmation` | **Partially implemented:** buyers can confirm paid, shipped orders idempotently. Scheduled escrow release requires confirmed receipt, a delivered shipment, recorded processing fees, the minimum hold period and no open dispute or risk hold. Automatic confirmation is opt-in and records its source after the configured delivery age, subject to dispute and risk-hold checks. |
| Disputes | `/orders/{orderId}/disputes` | Buyers can open and list their order disputes and add evidence. Administrators with `disputes.resolve` can dismiss disputes with a recorded reason. Administrators can request full refunds for held escrow. The worker returns commission to the store before issuing and verifying the refund. Buyers and authorized store members can read refund status. |
| Reviews | `/products/{productId}/reviews` | **Partially implemented:** public review listing and authenticated creation are available. Creation requires a paid order containing the product and is limited to one review per buyer and product. Platform reviewers with `reviews.moderate` can hide or restore reviews with recorded reasons and actor history. |
| Advertising | `/stores/{storeId}/advertising/campaigns`, `/advertising/events` | **Partially implemented:** authorized store members can create, list and update draft campaigns. Event intake is available. Campaigns can be funded from withdrawable wallet balances by members with both `advertising.manage` and `finance.manage`. Platform moderators approve or reject with `advertising.moderate`. Eligible sponsored cards are returned separately in discovery and search, with signed serving tokens. Deduplicated billable events debit prepaid budgets; scheduled processing returns unused funds. Pricing must be configured before approval. |
| Notifications | `/notifications` | **Partially implemented:** authenticated users can list their inbox and mark their own notifications read. External delivery remains pending. |
| Administration | `/administration/...` | **Partially implemented:** dispute list and detail require explicit platform permission `disputes.view`. Risk holds can be placed and cleared with the corresponding platform permission. Platform permission grants are provisioned outside public APIs. Dispute dismissal records the actor and reason; Full held-escrow refunds require `disputes.resolve` and enabled refund execution. Other audited operations remain pending. |

## Critical endpoint contracts

### Authentication currently implemented

- `POST /api/v1/auth/register` accepts `name`, `email`, `password`, `password_confirmation`, and `turnstileToken`; it returns `201` with the user in `data`. Registration does not sign the user in. Passwords must contain at least 12 characters and no more than 72 UTF-8 bytes.
- `POST /api/v1/auth/login` accepts `email`, `password`, and `turnstileToken`, creates a first-party Sanctum session, and returns the user in `data`.
- `POST /api/v1/auth/token` accepts the login fields and `deviceName`, and returns `data.token` once. Mobile clients must store it in Keychain or Keystore. Tokens expire after 30 days; operators should schedule Laravel's `sanctum:prune-expired --hours=24` command to remove expired token records.
- `POST /api/v1/auth/logout` requires authentication and revokes the current mobile token or invalidates the current web session. Other devices remain signed in.
- Registration, password/token login, and passkey login verify the Turnstile token server-side and share a limit of 10 requests per IP address per minute. Authenticated API requests are limited to 5 per minute per user and IP address. Configure `TURNSTILE_SECRET_KEY`; verification fails closed if it is absent or unavailable.
- Before web login, request `/sanctum/csrf-cookie` with credentials and send its `XSRF-TOKEN` cookie as the `X-XSRF-TOKEN` header on state-changing requests. Configure `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, and the session cookie domain for the actual web and API hosts. Production cookies must use HTTPS and `SESSION_SECURE_COOKIE=true`.

- Account recovery and verification endpoints, deployment requirements, and security limitations are documented in [Account email and password flows](../security/account-email-and-password.md).
- Authenticator codes, device revocation, and operational limits are documented in [Authenticator and device management](../security/authenticator-and-devices.md).
- Passkey enrollment, sign-in, credential management, and relying-party configuration are documented in [Passkeys](../security/passkeys.md).
- Password hashing and the post-quantum transition are documented in [Password hashing](../security/password-hashing.md) and [Post-quantum transition](../security/post-quantum-transition.md).

### Store member invitations

- `GET /api/v1/stores/{storeId}/members` requires active `members.manage` permission and returns active and inactive memberships scoped to that store.
- `POST /api/v1/stores/{storeId}/members` accepts `{ "email": "staff@example.com", "role": "inventory_manager" }` and returns `202` with an invitation id, normalized email, role and expiry. It sends an email; the raw random token is never returned or stored. The actor cannot grant a role with permissions they do not hold, and `owner` is not assignable.
- Configure `STORE_MEMBER_INVITATION_URL` as a trusted HTTPS frontend URL without a fragment. The email link carries `storeId`, `email` and the token in the URL fragment. The frontend must remove the fragment immediately, authenticate the intended account, and send only the token in the request body.
- `POST /api/v1/stores/{storeId}/members/invitations/accept` accepts `{ "token": "..." }`. It requires the authenticated user's verified email to match the invitation. Links are single-use and expire after 72 hours. A new invitation replaces the previous pending invitation for that store/email. Invalid, expired, replayed and mismatched invitations return `409 STORE_MEMBER_INVITATION_INVALID`; an active membership conflict returns `409 STORE_MEMBER_INVITATION_CONFLICT`.
- Email configuration or delivery failure returns `503`; failed deliveries remove the pending invitation. Cross-store membership identifiers return `404`. All authenticated routes retain the 5-per-minute authenticated API throttle.

### Store appearance

- `GET /api/v1/seller/stores/{storeSlug}/appearance` and `PUT` on the same path are owner-only. A staff member with `settings.manage` cannot edit the appearance.
- The update body is `{ "themeTemplate": "editorial", "colorTheme": "forest" }`. Values are restricted to the shared theme enums, stored on the store record, and returned in `{ data }`.
- Store slugs are generated from the name, made unique per store, and reserved web route names receive a `store-` prefix. Renaming the display name does not silently change the public slug.

### Store roles

- `GET /api/v1/stores/{storeId}/roles` returns system and custom role names with their permission codes.
- `POST /api/v1/stores/{storeId}/roles` accepts `{ "name": "support_agent", "permissions": ["orders.view"] }` and returns `201`. Names are unique within the store, use ASCII letters, digits, hyphens or underscores, and cannot reuse a system role name.
- `PATCH /api/v1/stores/{storeId}/roles/{roleName}` replaces the custom role name and permission set. Existing memberships and pending invitations follow a role rename through composite foreign keys.
- `DELETE /api/v1/stores/{storeId}/roles/{roleName}` returns `204` only when the custom role is not used by a member or pending invitation. System roles cannot be changed or deleted.
- Every operation requires active `members.manage`. Role permissions must be known `StorePermission` values, and the actor cannot grant permissions they do not hold. The role operation is denied if any requested permission exceeds the actor's active membership grants.

### Single-store checkout

`POST /api/v1/checkout`, with `Idempotency-Key` required.

```json
{ "cartId": "uuid", "deliveryOptionId": "uuid", "deliveryAddressId": "uuid", "couponCode": null }
```

The server loads the cart for the authenticated buyer and rejects the request with `422 MIXED_STORE_CHECKOUT_REJECTED` if any item's product belongs to a store other than the cart's store. It then recalculates prices and discounts, validates stock and delivery, and creates one order for one store. Client-sent prices are ignored. The response is `201` with the order and payment initialization instructions.

### Payment initialization and verification

- `POST /api/v1/orders/{orderId}/payments` creates a payment transaction and returns provider instructions. **Balances do not change.**
- `GET /api/v1/payments/{paymentId}` returns Kobbi's recorded status. It never marks a payment as paid based on client input.

### Payment webhooks

`POST /api/v1/webhooks/payments/bachs`

1. Verify `X-Bachs-Signature-V2` against the raw body (see [payment-architecture.md](../payments/payment-architecture.md)). On failure, return `400` (BACHs does not retry it) and write an audit log entry.
2. Store the event, deduplicated by the event `id`. Return `200` within 10 seconds. If storing fails, return `5xx` so BACHs retries.
3. Process the event asynchronously: verify with the provider, reconcile, and post to the ledger.

### Wallet balances

`GET /api/v1/stores/{storeId}/wallet` returns `lockedBalance` and `withdrawableBalance` as money objects derived from the ledger.

### Escrow release

Escrow release is not an open endpoint. It is triggered by buyer receipt confirmation (`POST /orders/{orderId}/receipt-confirmation`), the scheduled fallback policy, or an administrator dispute resolution.

### Withdrawal requests

`POST /api/v1/stores/{storeId}/withdrawals`, with `Idempotency-Key` required. The amount must be ≤ the withdrawable balance. A request that would draw on locked funds is rejected with `422 INSUFFICIENT_WITHDRAWABLE_BALANCE`.

### Advertising campaigns

`POST /api/v1/stores/{storeId}/advertising/campaigns` (`advertising.manage`). A promoted product must belong to `storeId`. Use `POST .../{campaignId}/fund` to reserve wallet funds, then `POST /administration/advertising/campaigns/{campaignId}/moderation` for a platform decision. `GET /advertising/sponsored` accepts a placement and a search query or product ID where applicable. Impression events require the returned serving token. Awareness uses configured per-impression pricing and other objectives use per-click pricing. Configure `ADVERTISING_IMPRESSION_COST_MINOR` and `ADVERTISING_CLICK_COST_MINOR` in NGN minor units. Zero disables approval for that pricing model. See [advertising-lifecycle.md](../diagrams/advertising-lifecycle.md).

### Storefront read endpoints used by the web and mobile apps

The web and mobile storefronts read through the `KobbiCatalogApi` interface in `packages/api-contracts/src/catalogApi.ts`, and every path comes from `catalogEndpoints` in the same file. Until these endpoints exist, both apps use the mock adapter in `packages/mock-catalog`. The web app switches to the real API with `NEXT_PUBLIC_KOBBI_CATALOG_DATA_SOURCE=api` (`apps/web/src/services/catalogApi.ts`). Every response is wrapped in `{ data }` and uses the shapes in `packages/api-contracts/src/catalog.ts` and `discovery.ts`.

| Method and path | Response `data` | Notes |
| --- | --- | --- |
| `GET /discovery/categories` | `MarketplaceCategory[]` | Category rail and Explore |
| `GET /discovery/home` | `MarketplaceHome` | Hero, trending stores, category rails, spotlight, curated collections |
| `GET /discovery/categories/{categorySlug}` | `CategoryPageData` | `404` for an unknown category |
| `GET /discovery/deals` | `ProductSummary[]` | Products with a compare-at price |
| `GET /search/suggestions?q=&store=` | `SearchSuggestion[]` | `store` scopes results to one store |
| `GET /stores/{storeSlug}` | `StoreProfile` | Includes `appearance` (`themeTemplate`, `colorTheme`) |
| `GET /stores/{storeSlug}/products?sort=&collection=&on_sale=&in_stock=&max_price_minor=` | `ProductSummary[]` | Sorting and filtering happen on the server |
| `GET /stores/{storeSlug}/products/{productSlug}` | `ProductPageData` | Product slugs are unique within a store; duplicates get a numeric suffix (`-2`) |
| `POST /carts` with `{ lines: CartLineInput[] }` | `StoreCart[]` | Groups lines by store and prices them; the client never totals money |
| `GET /seller/stores/{storeSlug}/appearance` | `StoreAppearance` | Authenticated owner only; determines editor access |
| `PUT /seller/stores/{storeSlug}/appearance` with `StoreAppearance` | `StoreAppearance` | Authenticated owner only; settings permission alone is insufficient |

Public product URLs are `/{storeSlug}/{productSlug}`, so store slugs must not collide with top-level web routes (`categories`, `stores`, `deals`, `carts`, `orders`, `account`, `saved`, `help`, `about`, `legal`, `seller`, `sign-in`, `sign-up`, `errors`, `language`). Reserve these names when stores are created.

## Shared contracts

TypeScript request and response types for web and mobile are in `packages/api-contracts`. Update them in the same change as the Laravel resource or request they describe.

The current successful resource responses use `{ data }`; cursor-paginated user
addresses add `meta.pagination` with `perPage`, `nextCursor` and `previousCursor`.
This is verified by `UserAddressTest`. Validation errors follow Laravel’s
`message` and field-keyed `errors` response, while application exceptions use
the typed `error` envelope. The shared `{ amountMinor, currency }` type is
`MinorCurrencyAmount` in `@kobbi/shared-types`, re-exported by
`@kobbi/api-contracts`; the API represents money with `App\Types\Money`.

The current successful resource responses use `{ data }`; cursor-paginated user
addresses add `meta.pagination` with `perPage`, `nextCursor` and `previousCursor`.
This is verified by `UserAddressTest`. Validation errors follow Laravel's
`message` and field-keyed `errors` response, while application exceptions use
the typed `error` envelope. The shared `{ amountMinor, currency }` type is
`MinorCurrencyAmount` in `@kobbi/shared-types`, re-exported by
`@kobbi/api-contracts`; the API represents money with `App\Types\Money`.

### Payment initialization configuration

POST /api/v1/payments accepts orderId and returns the payment ID, order ID, amount and hosted redirect URL. Repeated requests reuse the same intent. An initialized order cannot be cancelled until provider reconciliation is available. The server requires KOBBI_COMMISSION_BASIS_POINTS, KOBBI_PAYMENT_SUCCESS_URL and KOBBI_PAYMENT_CANCEL_URL. Configure HTTPS return URLs and an approved commission rate before enabling payments. A redirect does not verify payment.

### Financial execution controls

Withdrawal execution is disabled by default. Set `WITHDRAWAL_EXECUTION_ENABLED` and a positive `WITHDRAWAL_FEE_RESERVE_MINOR` only after confirming provider eligibility and fee policy. The allowance is reserved locally and does not cap the provider fee. An overrun or failed payout requires manual reconciliation.

Full dispute refunds are disabled by default. Set `REFUND_EXECUTION_ENABLED` after verifying provider funding and refund behavior in the sandbox. Refunds require held escrow, recorded processing fees and sufficient withdrawable funds for the processing fee. Partial refunds and refunds after escrow release require additional workflows. Provider failures remain held for review.

Read refund status at `GET /orders/{orderId}/refunds` or `GET /stores/{storeId}/orders/{orderId}/refunds` with the appropriate account or store permission.

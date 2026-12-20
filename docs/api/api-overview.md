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

Except for authentication and the current-user/profile/address/preference routes, these
groups are proposed contracts, not currently registered commerce endpoints.
See [Dashboard and launch-readiness plan](../design/dashboard-plan.md) for
implementation order and production acceptance gates.
The [Backend API inventory](backend-api-inventory.md) lists the required
buyer, seller, administration and integration operations.

| Group | Prefix | Notes |
| --- | --- | --- |
| Authentication | `/auth` | register, login, logout, email verification, password reset, token management. Turnstile token on register and login. |
| Users | `/users/me` | own profile, addresses, preferences |
| Public marketplace | `/discovery`, `/search`, `/products`, `/stores`, `/categories`, `/collections`, `/deals` | public data only. Responses mark sponsored items with `isSponsored: true` |
| Store management | `/stores/{storeId}` | create a store, update settings, verification |
| Store members | `/stores/{storeId}/members` | invite, change role, remove. Requires `members.manage` |
| Products | `/stores/{storeId}/products` | seller catalogue management, scoped to the store |
| Inventory | `/stores/{storeId}/inventory` | stock levels and adjustments |
| Carts | `/carts` | buyer's store-specific carts. `POST /carts/{storeId}/items` |
| Checkout | `/checkout` | single-store checkout from one cart |
| Orders | `/orders` (buyer), `/stores/{storeId}/orders` (seller) | separate buyer and store views |
| Payments | `/payments` | initialize and query status. Status queries are read-only |
| Payment webhooks | `/webhooks/payments/bachs` | unauthenticated; signature-verified; rate limited |
| Virtual accounts | `/stores/{storeId}/virtual-accounts` | requires `finance.view`; account number masked unless `finance.manage` |
| Wallets | `/stores/{storeId}/wallet` | locked and withdrawable balances, ledger-backed history |
| Withdrawals | `/stores/{storeId}/withdrawals` | requires `finance.withdraw` and an idempotency key |
| Deliveries | `/stores/{storeId}/deliveries`, `/orders/{orderId}/tracking` | |
| Order receipts | `/orders/{orderId}/receipt-confirmation` | buyer only |
| Disputes | `/orders/{orderId}/disputes` | |
| Reviews | `/products/{productId}/reviews` | verified purchasers only |
| Advertising | `/stores/{storeId}/advertising/campaigns`, `/advertising/events` | campaign management, and impression and click intake |
| Notifications | `/notifications` | |
| Administration | `/administration/...` | platform administrator permissions only |

## Critical endpoint contracts

### Authentication currently implemented

- `POST /api/v1/auth/register` accepts `name`, `email`, `password`, `password_confirmation`, and `turnstileToken`; it returns `201` with the user in `data`. Registration does not sign the user in. Passwords must contain at least 12 characters and no more than 72 UTF-8 bytes.
- `POST /api/v1/auth/login` accepts `email`, `password`, and `turnstileToken`, creates a first-party Sanctum session, and returns the user in `data`.
- `POST /api/v1/auth/token` accepts the login fields and `deviceName`, and returns `data.token` once. Mobile clients must store it in Keychain or Keystore. Tokens expire after 30 days; operators should schedule Laravel's `sanctum:prune-expired --hours=24` command to remove expired token records.
- `POST /api/v1/auth/logout` requires authentication and revokes the current mobile token or invalidates the current web session. Other devices remain signed in.
- Registration and both login endpoints verify the Turnstile token server-side and share a limit of 10 requests per IP address per minute. Configure `TURNSTILE_SECRET_KEY`; verification fails closed if it is absent or unavailable.
- Before web login, request `/sanctum/csrf-cookie` with credentials and send its `XSRF-TOKEN` cookie as the `X-XSRF-TOKEN` header on state-changing requests. Configure `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, and the session cookie domain for the actual web and API hosts. Production cookies must use HTTPS and `SESSION_SECURE_COOKIE=true`.

- Account recovery and verification endpoints, deployment requirements, and security limitations are documented in [Account email and password flows](../security/account-email-and-password.md).
- Authenticator codes, device revocation, and operational limits are documented in [Authenticator and device management](../security/authenticator-and-devices.md).
- Passkey enrollment, sign-in, credential management, and relying-party configuration are documented in [Passkeys](../security/passkeys.md).
- Password hashing and the post-quantum transition are documented in [Password hashing](../security/password-hashing.md) and [Post-quantum transition](../security/post-quantum-transition.md).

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

`POST /api/v1/stores/{storeId}/advertising/campaigns` (`advertising.manage`). A promoted product must belong to `storeId`. Campaigns go through payment and moderation before activation. See [advertising-lifecycle.md](../diagrams/advertising-lifecycle.md).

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

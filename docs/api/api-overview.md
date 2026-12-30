# API overview

The API base path is `/api/v1`. Laravel registers routes in
`apps/api/routes/api.php`. The [registered routes](registered-routes.md)
list actual methods, paths, middleware and controllers. The
[implementation inventory](backend-api-inventory.md) distinguishes implemented,
partial and planned capabilities. [Target contracts](target-api-contracts.md)
describe future or broader behavior and are not deployment guarantees.

## Conventions

| Topic | Behavior |
| --- | --- |
| Versioning | Breaking changes require a new API version. |
| Identifiers | Private resources use UUIDs. Public store and product paths use slugs. |
| Money | Integer minor units and currency, such as `{"amountMinor":125000,"currency":"NGN"}`. |
| Success | Resources use a `data` envelope. A 204 response has no body. Pagination varies by endpoint. |
| Errors | `{"error":{"code":"STRING_CODE","message":"...","details":{},"retryable":false}}`. Validation fields are in `details.fields`. |
| Authentication | Sanctum first-party session cookies for web, bearer tokens for mobile. |
| Rate limits | Protected routes share 5 requests per minute per authenticated user. Authentication routes also have a separate 10/minute per-IP throttle. |
| Authorization | Authentication identifies the caller. Resource ownership and platform permissions are checked separately. |

The authenticated limiter uses Laravel's cache. Configure a shared cache such as
Redis across API instances to enforce one budget. A 429 response is retryable;
honor `Retry-After` when present. Rate limiting does not replace authorization.

## Account security

- `POST /auth/register` accepts name, email, password, password confirmation and
  `turnstileToken`. Registration does not sign the user in.
- `POST /auth/login` creates a web session. `POST /auth/token` accepts a device
  name and returns a token for mobile. Password login requires a fresh
  `code` when TOTP is enabled.
- Registration, password/token login and passkey login require server-verified
  Turnstile. Configure `TURNSTILE_SECRET_KEY`; verification fails closed.
- Web clients first request `/sanctum/csrf-cookie` with credentials and send the
  XSRF cookie as `X-XSRF-TOKEN` on state-changing requests.
- Logout revokes the current credential. Device endpoints can revoke other
  owned sessions or tokens.
- See [account email and password flows](../security/account-email-and-password.md),
  [authenticator and devices](../security/authenticator-and-devices.md) and
  [passkeys](../security/passkeys.md) for exact request formats and limits.

## Catalogue and stores

Public discovery returns eligible published catalogue data. The home page
uses published collections and eligible store products for curation. The feed
supports user follows and opted-in search activity. See
[public discovery](public-discovery.md).

Authenticated users can create draft stores and list their active owned stores.
Owners and authorized store members manage product drafts, variants, collections and inventory. Verification evidence remains owner-only. Platform permissions govern taxonomy and verification review.
Hosted BACHs onboarding is available. The verification response keeps
`canSell` false until current provider and financial readiness gates pass. See
[seller onboarding](../payments/seller-onboarding.md).

`POST /carts` returns server-priced store-separated quotes. It does not persist
a cart, reserve stock or create an order. Authenticated `/carts` endpoints persist buyer carts. Wallet reads are available to authorized store staff. Checkout, payment,
withdrawal, dispute and advertising APIs are documented in [financial workflows](financial-workflows.md) and [advertising](advertising-and-realtime.md). The notification inbox receives conversation messages. See the
[implementation inventory](backend-api-inventory.md) and [marketplace operations](marketplace-operations.md) before integrating.

## Shared contracts

Types are in `packages/api-contracts`. Update the resource, request and client
types together when changing a registered contract. Target client interfaces
can include functionality that is still served by mock adapters.

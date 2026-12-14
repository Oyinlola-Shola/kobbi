# Dashboard and launch-readiness plan

## Decision and current evidence

Kobbi remains a multi-store marketplace with optional seller SaaS features, not
an isolated ecommerce platform for each tenant. One User can buy, own stores,
and work for stores. Keep the Laravel modular monolith and shared PostgreSQL
database described in [tenancy architecture](../architecture/tenancy-architecture.md).

The storefront is a useful prototype, not a production-ready commerce system.
At this assessment, `apps/api/routes/api.php` registers authentication,
account security, and the current-user endpoint. The commerce endpoint groups
in [API overview](../api/api-overview.md) are planned, not registered routes.
Checkouts, Orders, Administration, and StoreSubscriptions currently have
directory markers rather than executable domain operations.

Web has an account page, device management, an orders empty state, saved-items
UI, and a store appearance editor. These are not full dashboards.
Mobile has onboarding, discovery, products, store themes, carts and account
screens, but its default authentication and catalogue providers are mocks.
Its onboarding flag and cart are in memory, and checkout is not implemented.

Android sources are tracked, and GitHub CI builds a test-signed APK.
See [GitHub validation and test APK](../deployment/github-ci.md).

## Compact pre-mortem

- **Risk verdict:** High launch risk because money, fulfilment, and access
  controls are not yet verified end to end.
- **Main assumption:** A buyer can safely complete a real single-store order
  and the seller can receive the correct proceeds.
- **Evidence first:** One sandbox purchase through verified BACHs payment,
  delivery, buyer receipt, ledger-backed escrow release, and withdrawal.
- **Do next:** Implement that vertical slice with buyer order tracking,
  seller fulfilment, and administrator exception handling.
- **Delay:** Paid plans, custom domains, advanced analytics, advertising,
  automation, and extensive dashboard customization until the core works.

## Shared dashboard design

The initial implementation now provides `/account/dashboard`,
`/seller/stores/{storeSlug}/dashboard` and `/administration` on web.
On mobile, Account opens buyer, seller, admin/superadmin, activity and messages
workspaces. These starters include read-model sections, named conversations and
demo administrator grants, not complete production commerce workflows.
Both clients use shared typed interfaces and separate mock/HTTP adapters.
Production HTTP mode does not silently fall back to demo data or demo roles.
Buyer and seller preview orders include explicit product identifiers, store-scoped
product links, quantities and purchase prices. Their sample totals are derived
from those lines. Seller order links resolve within the selected store; missing
catalog fixtures fail explicitly instead of linking an unrelated product.
An authenticated event transport can be supplied on mobile; without one,
subscriptions are absent and the user explicitly refreshes messages.

Web retries preserve a send identifier for the same conversation and draft.
Neither client sends a claimed sender name or role to the messaging endpoint.
The backend must still implement the inventory and enforce all policies.

- Web uses a persistent desktop sidebar, a compact mobile drawer, page titles,
  breadcrumbs, contextual actions, and server-paginated tables.
- Buyer pages prioritize order cards and tracking rather than revenue charts.
- Store pages have a store switcher that clears store-specific selections and
  reloads authorized data. Never reuse private responses across stores.
- Admin pages use a separate shell and navigation. Store ownership never
  grants platform administrator access.
- Show only server-authorized actions, with server checks on every request.
  A hidden button is not authorization.
- Use shared light/dark tokens, loading skeletons, empty states, permission
  states, inline validation, retries, and confirmation for consequential actions.
- Filters, date ranges and pagination are reflected in web URLs. Money is
  returned in minor units; aggregates and financial decisions come from the API.

## Buyer dashboard

Reuse `/account`, `/orders`, `/saved` and `/account/devices`.
New paths below are proposed, not existing routes.

| Area | Planned screens and actions |
| --- | --- |
| Overview `/account` | Active orders, delivery updates, saved items, support shortcuts |
| Orders `/orders`, `/orders/{orderId}` | Status timeline, order items, tracking, server-authorized cancellation and receipt confirmation |
| Support `/orders/{orderId}/disputes` | Open a dispute, upload evidence, see resolution and refund status |
| Saved `/saved` | Persistent wishlist, availability, links to store-scoped products |
| Addresses `/account/addresses` | Address list, add/edit, default delivery address |
| Security `/account/security` | Password, verification, authenticator, passkeys and devices |
| Preferences `/account/preferences` | Notification, language and display preferences |

Buyer APIs scope records to the authenticated User. Do not report "No orders"
when an endpoint is missing or a request failed.
Receipt confirmation explicitly explains its escrow consequence; the backend
decides eligibility and handles retries idempotently.
Review reminders must be determined server-side from the buyer's confirmed
receipt time, no earlier than seven days later, and scoped to eligible purchased
products. A dismissed reminder must not appear repeatedly; existing reviews,
refunds and disputes must be checked before prompting. The client must not
invent receipt dates, eligibility, or a successful review. Review submission
and notification scheduling remain backend work.

## Store dashboard

Proposed root: `/seller/stores/{storeSlug}`. Resolve the public slug to the
store identifier on the server; all private repository calls use `storeId`.
Keep the existing `/seller/stores/{storeSlug}/appearance` editor.

| Area | Planned screens and actions |
| --- | --- |
| Overview | Orders to fulfil, low stock, verified sales, locked and withdrawable balances |
| Catalogue `/products` | Product list/editor, variants, media, publishing and collections |
| Inventory `/inventory` | Stock levels, adjustments with reasons, append-only movement history |
| Orders `/orders` | Order list/detail, fulfilment, delivery and refund/dispute context |
| Finance `/finance` | Ledger-backed balances, transactions, payouts and withdrawal requests |
| Appearance `/appearance` | Five layouts and colour library, preview and save; owner only |
| Settings `/settings` | Store profile, shipping settings, verification |
| Team `/members` | Invitations, roles, removal and permission review |
| Growth `/advertising` | Later: campaign funding, moderation, performance and promotions |
| Plan `/billing` | Later, only if paid store subscriptions are explicitly approved |

Map catalogue, inventory, orders, finance and team actions to existing store
permission conventions (`products.manage`, `inventory.manage`, `orders.manage`,
`finance.view`, `finance.withdraw`, `members.manage`, `settings.manage`).
Theme editing remains strictly owner-only, even for a manager with settings
permission. Other stores' private records return 404.
Locked funds must never be included in a withdrawable balance.

## Platform admin dashboard

Proposed web root: `/administration`. The same administration workspace must
be available on mobile through Account, not an extra buyer navigation tab.
Normal admin and superadmin are distinct platform roles.

| Area | Planned screens and actions |
| --- | --- |
| Operations | Failed jobs/webhooks, pending verification, unresolved disputes |
| Users and stores | Search, details, verification and audited restriction workflows |
| Moderation | Product, review and store reports with reasoned decisions |
| Disputes and refunds | Evidence review, authorized resolution and status history |
| Finance | Read-only ledger, reconciliation exceptions, settlement and withdrawal review |
| Audit | Searchable append-only actor/action/subject history |
| Platform settings | Audited settings changes; never expose secrets in dashboard responses |

Only a superadmin creates normal administrators and grants an allowlisted
permission set. A normal administrator cannot create administrators, grant
permissions, promote themselves or change superadmin access. Require strong
authentication and explicit confirmation for high-impact actions.
Refunds and dispute resolutions invoke
domain commands, not direct ledger edits. Record actor, reason and outcome.
Keep bulk financial actions and impersonation out of the first release.

## Mobile navigation

Show **Home, Explore and Account** in the buyer dock; Search and Cart remain
available from screen shortcuts, not as bottom tabs.
Use a compact safe-area-aware dock with persistent labels, a contrasting
selected icon pill, pressed feedback, and an accessible cart count.
Hide the dock while the keyboard is open. Each tab retains its own stack;
reselecting the active tab returns to its root. Android back behavior remains.
The dock occupies layout space rather than covering product or checkout actions.

Orders, saved items and security remain within Account. Seller tools enter
from Account through an authorized store picker; do not add more buyer tabs.
After the web seller vertical slice works, add a mobile seller workspace for
orders, inventory alerts and store appearance. Expose administration from
Account for authorized platform staff, with mobile-appropriate lists and detail
views. Verify narrow devices, large text, safe areas, keyboards, screen
readers, reduced motion and light/dark mode on actual native builds.

## Delivery sequence and acceptance gates

1. **Restore runnable foundations.** Restore native project files, establish
   Android/iOS builds, configure API origins, and implement secure mobile
   token storage, real authentication, onboarding persistence and logout.
   Gate: cold launch, sign-in, token expiry/revocation and offline recovery.
2. **Publish real catalogue and tenancy.** Implement storefront reads and
   authorized store management through shared contracts and repositories.
   Gate: cross-store access tests, owner-only themes, unavailable-data states.
3. **Deliver one complete purchase.** Server-priced cart, stock validation,
   single-store checkout, verified BACHs Connect payment and order creation.
   Gate: retries, duplicate/out-of-order webhooks, rejected mixed-store carts,
   and no balance updates before payment verification.
4. **Deliver the three dashboard essentials together.** Buyer order tracking
   and receipt/dispute actions; seller fulfilment and balances; admin exception
   and dispute review. Gate: permission tests, delivery-to-escrow lifecycle,
   immutable balanced ledger, refunds and locked-fund withdrawal rejection.
5. **Harden for launch.** Backups with restore drills, queue monitoring,
   reconciliation, rate limits, audit retention, legal review, accessibility,
   responsive/device tests and production deployment checks.
   Gate: staging end-to-end purchases and a monitored rollback exercise.
6. **Add SaaS extras only after approval.** Define plan pricing, entitlements,
   billing lifecycle, grace periods and downgrade behavior before subscriptions.
   Gates: backend-enforced limits and billing webhook idempotency; do not
   assume that a StoreSubscriptions directory is a working billing system.

## Activity and communication scope

All three workspaces include activity and communication entry points on web
and mobile. Buyer activity shows their own meaningful account, purchase,
support and store-interaction events. Admin audit shows authorized management
events with actor identity, target, timestamp and outcome. Do not interpret
"track everything" as collecting passwords, tokens, keystrokes or private
payloads. The backend records durable events; a client-only timeline is a demo.

Support covers buyer-to-platform, store-to-platform and buyer-to-store threads.
Every message returns the individual sender's identifier, name and role;
the recipient must never see an anonymous shared "Admin" reply.
Support assignment changes preserve previous authors and message ordering.
The sender is derived from authentication, never from a client-sent name.
Messages and administration grants have auditable histories.

The initial UI uses a shared in-memory communication adapter with live
subscriptions inside one application session, idempotent send identifiers,
membership checks and named messages. This is not a deployed real-time server,
durable history or cross-device communication. Production needs private
channel authorization, persisted messages, reconnection replay and receipts.
See [Communication architecture](../architecture/communication-architecture.md).

## Seeded mock sign-in accounts

Use the normal `/sign-in` email/password form on web, or Sign in under Account
on mobile. There are no "Continue as demo" buttons. All accounts below use
the password `KobbiDemo2026!`.

| Role | Email | Web destination |
| --- | --- | --- |
| Buyer | `buyer@demo.kobbi.test` | `/account/dashboard` |
| Store owner | `owner@demo.kobbi.test` | `/seller/stores/adire-atelier/dashboard` |
| Admin | `admin@demo.kobbi.test` | `/administration?demoRole=admin` |
| Superadmin | `superadmin@demo.kobbi.test` | `/administration?demoRole=superadmin` |

These are fictional frontend fixtures, not Laravel database users or production
credentials. Unknown accounts and incorrect passwords are rejected. Web mock
sessions retain only the fixture email in session storage; mobile mock sessions
are in memory. No real token is issued. Web API mode and mobile HTTP mode do
not use these accounts to bypass backend authentication or permissions.

The signed-in desktop header shows the account menu instead of Sign in.
Mobile web account controls live in the menu drawer, not the header.
Buyer fixtures cannot customize stores, open seller workspaces or
select an administrator/chat identity. Store owners can customize only their
own stores. Mobile Account lists only eligible workspaces. Message store on
either platform starts or reopens the current account's store conversation;
web preserves the store return path when a visitor first needs to sign in.

Dashboard request/response contracts must be added in `packages/api-contracts`
alongside the corresponding Laravel requests/resources and route tests.
Use queries for reads, commands for state changes, dependency injection,
and repository-only database access. Never add an API path merely to make
a placeholder button appear operational.

# Frontend architecture (Next.js web)

Location: `apps/web`. Stack: Next.js 16.5.1, App Router, TypeScript, React 19.

## Principles

- The browser is not trusted. Prices, discounts, checkout eligibility, stock, wallet balances, and permissions always come from the API. The web app only displays them and hides actions the API would reject anyway, as a usability aid.
- Route files in `src/app` compose features. They do not contain data-fetching logic, business rules, or large UI blocks.
- API types come from `@kobbi/api-contracts`. Do not hand-write response shapes in feature code.

## Structure

```
src/
├── app/                       routes only (App Router)
│   ├── (marketplace)/         public: home, products, stores, categories, search, deals, campaigns
│   ├── (authentication)/      sign-in, registration, password reset, email verification
│   ├── (buyer)/               buyer account: orders, carts, addresses, wishlist, notifications
│   ├── (seller)/              seller dashboard, scoped to a selected store
│   ├── (administration)/      platform administration
│   ├── api/                   Next.js route handlers (session cookie bridging only; no business logic)
│   ├── layout.tsx, error.tsx, loading.tsx, not-found.tsx
├── components/                reusable presentational components by area (ui, layouts, marketplace, ...)
├── features/<feature>/        feature modules: components, hooks, API calls, form schemas
├── services/                  API client (fetch wrapper, auth headers, error mapping)
├── lib/                       framework helpers (for example server-only utilities)
├── hooks/                     cross-feature hooks
├── providers/                 React context providers (session, query cache, theme)
├── config/                    typed runtime configuration (reads NEXT_PUBLIC_* once)
├── constants/, types/, utils/, styles/
```

Route groups in parentheses do not change URLs. Seller routes are nested under a store segment (for example `/seller/stores/[storeId]/products`), so the active store is always explicit and is sent to the API.

## Feature module shape

```
features/carts/
├── api/            getStoreCarts.ts, addProductToStoreCart.ts (call services/apiClient)
├── components/     StoreCartList.tsx
├── hooks/          useStoreCarts.ts
└── schemas/        input validation for forms (UX only; the API validates again)
```

## Area boundaries

| Area | Screens (to be implemented later) |
| --- | --- |
| Public marketplace | Global homepage sections (ranked, trending, recommended, recent, deals, sponsored), product discovery, store discovery, store pages, product details, search and filters, reviews |
| Buyer | Profile, addresses, store-specific carts, orders, payment history, tracking, receipt confirmation, wishlist, notifications |
| Seller | Stores, members and permissions, products and variants, inventory, orders, deliveries, wallet (locked and withdrawable), withdrawals, virtual account, promotions, advertising campaigns, analytics |
| Administration | Users, store moderation and verification, product moderation, campaign approval, payment and financial monitoring, disputes, analytics, audit logs |

Sponsored items must always be rendered with a visible "Sponsored" label, driven by the API's `isSponsored` field.

## Authentication

The web app uses Sanctum's SPA cookie authentication against the API domain. The API and web app must share a parent domain, and `SANCTUM_STATEFUL_DOMAINS` must be configured. Route handlers in `src/app/api` are limited to session bridging, if it is needed at all.

The header, account pages and store controls share a reactive authenticated-user
store. Successful sign-in and sign-out refresh it; obsolete requests cannot
overwrite a newer session. Connection failures show an explicit retry state,
not a false signed-out state. The desktop header has an account menu containing
dashboard, messages, settings and sign-out. On mobile web these controls live
inside the menu drawer, never in the compact header.

Store customization reads owner-authorized access for the current account and
store. Mock catalogue reads and writes resolve owned stores from the actual
seeded session rather than assuming the seller fixture is signed in. The API
remains the permission authority in HTTP mode. Store-message actions start or
reuse a scoped conversation and navigate to its returned identifier.

## Testing

Tests live next to features in `__tests__` folders, or in `apps/web/tests`. No test runner is installed yet. When the first feature logic is written, add the runner the team chooses (for example Vitest with Testing Library) and a `test` script. Do not add a framework before there is code to test.

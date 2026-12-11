# AGENTS.md: Kobbi web (Next.js)

The root `AGENTS.md` rules apply here too. This file adds the web-specific rules.

## This is not the Next.js you know

Next.js `16.5.1` has breaking changes compared with older versions. Before writing Next.js code, read the relevant guide in `node_modules/next/dist/docs/`, and follow any upgrade reminders printed by `next dev` or `next build`.

## Rules

- Use the App Router under `src/app`. Route files compose features; they contain no business logic or direct `fetch` calls.
- Route groups: `(marketplace)` for public pages, `(authentication)`, `(buyer)`, `(seller)`, and `(administration)`. Seller routes carry the store in the URL (`/seller/stores/[storeId]/...`).
- Feature code lives in `src/features/<feature>/` (`api/`, `components/`, `hooks/`, `schemas/`). Reusable presentational components live in `src/components/`.
- Every API call goes through `src/services/apiClient.ts` and uses types from `@kobbi/api-contracts`.
- The browser never decides prices, discounts, checkout eligibility, stock, balances, or permissions. Display what the API returns. Money is `{ amountMinor, currency }`; format it for display only.
- Label sponsored items whenever the API sets `isSponsored`.
- Read configuration only in `src/config/`. Public values use `NEXT_PUBLIC_*` (see `.env.example`).
- No comments of any kind. ESLint enforces this with the `kobbi/no-comments` rule from `@kobbi/eslint-config`.
- No file over 250 lines (`pnpm validate:structure`).

## Commands

```bash
pnpm --filter @kobbi/web dev
pnpm --filter @kobbi/web lint
pnpm --filter @kobbi/web typecheck
pnpm --filter @kobbi/web build
```

Architecture: `docs/architecture/frontend-architecture.md`.

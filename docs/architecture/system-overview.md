# System overview

Diagram: [system-architecture.mmd](../diagrams/system-architecture.mmd)

## Components

| Component | Location | Technology | Responsibility |
| --- | --- | --- | --- |
| API | `apps/api` | Laravel 13.46.0, PHP 8.5 | All business rules, authorization, persistence, payments, and ledger |
| Web | `apps/web` | Next.js 16.5.1, App Router, TypeScript | Marketplace, buyer dashboard, seller dashboard, and administration UI |
| Mobile | `apps/mobile` | React Native 0.89.0, TypeScript | Buyer and seller mobile experience |
| Shared contracts | `packages/api-contracts` | TypeScript | API request and response types used by web and mobile |
| Shared types | `packages/shared-types` | TypeScript | Frontend-only shared types (for example `MinorCurrencyAmount`) |
| Database | VPS | PostgreSQL | Single shared database with a `store_id` tenant boundary |
| Cache, queues, locks | VPS | Redis | Cache, queue transport, distributed locks, rate limiting, deduplication keys |
| Object storage | Cloudflare | R2 (S3-compatible API) | Product media, store media, documents, delivery evidence |
| Edge | Cloudflare | DNS, proxy, CDN, free WAF rules, Turnstile | Routing, TLS, caching, and bot protection |
| Payments | External | BACHs | Payment collection, virtual accounts (if supported), webhooks |

## Core principles

1. **One backend, many clients.** Web and mobile clients call the same versioned API (`/api/v1`). Neither client holds pricing, checkout, escrow, or wallet logic.
2. **Modular monolith.** Business domains are services inside one Laravel application and one database. See [modular-monolith.md](modular-monolith.md).
3. **Tenant isolation by `store_id`.** Store-owned data is always scoped and authorized by store membership. See [tenancy-architecture.md](tenancy-architecture.md).
4. **One store per checkout.** Each checkout and order belongs to exactly one store. See [single-store-checkout.mmd](../diagrams/single-store-checkout.mmd).
5. **The ledger is the financial source of truth.** Balances come from immutable, balanced ledger entries in integer minor units. See [wallet-and-ledger.md](../payments/wallet-and-ledger.md).
6. **Only verified provider events move money.** Client redirects and initialization responses never change balances. See [payment-architecture.md](../payments/payment-architecture.md).

## Request lifecycle

1. The client calls `https://api.<domain>/api/v1/...` through Cloudflare, then Nginx on the VPS.
2. Middleware authenticates the request (Sanctum), applies rate limits, and builds the request context.
3. A controller validates input (`app/Validators`), builds a DTO (`app/Dtos` or `Services/<Domain>/dtos`), and authorizes it (`app/Policies`).
4. The controller calls one command (state change) or one query (read) in `app/Services/<Domain>`.
5. The command or query uses repository contracts (`app/Interfaces`). Their implementations in `app/Repositories` access PostgreSQL.
6. Side effects run through events, listeners, and queued jobs (Redis queue).
7. The controller returns a resource (`app/Resources`) with a consistent response envelope.

## Asynchronous work

Queue workers handle notifications, media processing, advertising impression and click aggregation, ranking signal computation, payment webhook processing, settlement, and reconciliation. The scheduler triggers campaign expiry, the receipt fallback policy, and daily reconciliation.

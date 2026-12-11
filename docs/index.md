# Kobbi documentation

Kobbi is a multi-store marketplace. Independent sellers run stores, and buyers discover, compare, and buy products from any eligible store. This directory explains the architecture, and every document here matches the actual repository layout.

## Start here

| Topic | Document |
| --- | --- |
| How the whole system fits together | [architecture/system-overview.md](architecture/system-overview.md) |
| Laravel API layers and conventions | [architecture/backend-architecture.md](architecture/backend-architecture.md) |
| Modular monolith rules | [architecture/modular-monolith.md](architecture/modular-monolith.md) |
| Commands, queries, and file layout | [architecture/cqrs-conventions.md](architecture/cqrs-conventions.md) |
| Naming rules | [architecture/naming-conventions.md](architecture/naming-conventions.md) |
| Service list and ownership | [architecture/service-boundaries.md](architecture/service-boundaries.md) |
| Tenancy model | [architecture/tenancy-architecture.md](architecture/tenancy-architecture.md), [tenancy/multi-store-tenancy.md](tenancy/multi-store-tenancy.md) |
| Next.js web application | [architecture/frontend-architecture.md](architecture/frontend-architecture.md) |
| Visual and interaction design guide | [design/design.md](design/design.md) |
| React Native mobile application | [architecture/mobile-architecture.md](architecture/mobile-architecture.md) |
| API conventions and endpoint groups | [api/api-overview.md](api/api-overview.md) |
| PostgreSQL schema plan and constraints | [database/database-architecture.md](database/database-architecture.md) |
| Payments, BACHs, and virtual accounts | [payments/payment-architecture.md](payments/payment-architecture.md) |
| Ledger and wallet balances | [payments/wallet-and-ledger.md](payments/wallet-and-ledger.md) |
| Escrow release and settlement | [payments/escrow-and-settlement.md](payments/escrow-and-settlement.md) |
| Security controls | [security/security-architecture.md](security/security-architecture.md) |
| Deployment on Cloudflare and the VPS | [deployment/deployment-architecture.md](deployment/deployment-architecture.md) |

## Diagrams

All diagrams are Mermaid source files in [diagrams/](diagrams/). Render them with any Mermaid-compatible viewer or run `pnpm validate:diagrams`.

| # | Diagram | File |
| --- | --- | --- |
| 1 | Complete system architecture | [system-architecture.mmd](diagrams/system-architecture.mmd) |
| 2 | Multi-store tenancy and user relationships | [tenancy-relationships.mmd](diagrams/tenancy-relationships.mmd) |
| 3 | Global marketplace discovery pipeline | [marketplace-discovery.mmd](diagrams/marketplace-discovery.mmd) |
| 4 | Advertising campaign lifecycle | [advertising-lifecycle.mmd](diagrams/advertising-lifecycle.mmd) |
| 5 | Single-store cart and checkout | [single-store-checkout.mmd](diagrams/single-store-checkout.mmd) |
| 6 | BACHs payment and virtual account flow | [payment-flow.mmd](diagrams/payment-flow.mmd) |
| 7 | Wallet, escrow, and settlement lifecycle | [wallet-escrow-settlement.mmd](diagrams/wallet-escrow-settlement.mmd) |
| 8 | Order fulfilment and buyer receipt | [order-fulfilment.mmd](diagrams/order-fulfilment.mmd) |
| 9 | Data model (split into three ERDs) | [database-erd.mmd](diagrams/database-erd.mmd), [database-erd-financial.mmd](diagrams/database-erd-financial.mmd), [database-erd-advertising.mmd](diagrams/database-erd-advertising.mmd) |
| 10 | Deployment architecture | [deployment-architecture.mmd](diagrams/deployment-architecture.mmd) |
| 11 | Authentication and authorization | [authorization-flow.mmd](diagrams/authorization-flow.mmd) |
| 12 | Media upload pipeline | [media-upload-flow.mmd](diagrams/media-upload-flow.mmd) |

## Changing the architecture

When an architectural decision changes, update the affected documents and diagrams in the same change, and update [AGENTS.md](../AGENTS.md) if a project rule changes.

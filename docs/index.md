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
| Buyer, store and admin dashboards and launch gates | [design/dashboard-plan.md](design/dashboard-plan.md) |
| Support chat, platform roles and activity history | [architecture/communication-architecture.md](architecture/communication-architecture.md) |
| React Native mobile application | [architecture/mobile-architecture.md](architecture/mobile-architecture.md) |
| Registered API routes | [api/registered-routes.md](api/registered-routes.md) |
| API conventions and endpoint groups | [api/api-overview.md](api/api-overview.md) |
| Target API contracts | [api/target-api-contracts.md](api/target-api-contracts.md) |
| Marketplace operations | [api/marketplace-operations.md](api/marketplace-operations.md) |
| Financial workflows | [api/financial-workflows.md](api/financial-workflows.md) |
| Advertising and real-time delivery | [api/advertising-and-realtime.md](api/advertising-and-realtime.md) |
| Implementation traceability | [api/implementation-traceability.md](api/implementation-traceability.md) |
| PR completion audit | [api/pr21-completion-audit.md](api/pr21-completion-audit.md) |
| Backend API implementation inventory | [api/backend-api-inventory.md](api/backend-api-inventory.md) |
| Step-by-step backend coding checklist | [backend-coding-roadmap.md](backend-coding-roadmap.md) |
| PostgreSQL schema plan and constraints | [database/database-architecture.md](database/database-architecture.md) |
| Payments, BACHs, and virtual accounts | [payments/payment-architecture.md](payments/payment-architecture.md) |
| Seller onboarding and verification status | [payments/seller-onboarding.md](payments/seller-onboarding.md) |
| Media storage and upload lifecycle | [architecture/media-storage.md](architecture/media-storage.md) |
| Ledger and wallet balances | [payments/wallet-and-ledger.md](payments/wallet-and-ledger.md) |
| Escrow release and settlement | [payments/escrow-and-settlement.md](payments/escrow-and-settlement.md) |
| Security controls | [security/security-architecture.md](security/security-architecture.md) |
| Account email and password flows | [security/account-email-and-password.md](security/account-email-and-password.md) |
| Deployment on Cloudflare and the VPS | [deployment/deployment-architecture.md](deployment/deployment-architecture.md) |
| GitHub CI and downloadable Android test APK | [deployment/github-ci.md](deployment/github-ci.md) |

## Diagrams

All diagrams use Mermaid code blocks in Markdown files in [diagrams/](diagrams/), so GitHub renders them directly. Run `pnpm validate:diagrams` to check their syntax.

| # | Diagram | File |
| --- | --- | --- |
| 1 | Complete system architecture | [system-architecture.md](diagrams/system-architecture.md) |
| 2 | Multi-store tenancy and user relationships | [tenancy-relationships.md](diagrams/tenancy-relationships.md) |
| 3 | Global marketplace discovery pipeline | [marketplace-discovery.md](diagrams/marketplace-discovery.md) |
| 4 | Advertising campaign lifecycle | [advertising-lifecycle.md](diagrams/advertising-lifecycle.md) |
| 5 | Single-store cart and checkout | [single-store-checkout.md](diagrams/single-store-checkout.md) |
| 6 | BACHs payment and virtual account flow | [payment-flow.md](diagrams/payment-flow.md) |
| 7 | Wallet, escrow, and settlement lifecycle | [wallet-escrow-settlement.md](diagrams/wallet-escrow-settlement.md) |
| 8 | Order fulfilment and buyer receipt | [order-fulfilment.md](diagrams/order-fulfilment.md) |
| 9 | Data model (split into three ERDs) | [database-erd.md](diagrams/database-erd.md), [database-erd-financial.md](diagrams/database-erd-financial.md), [database-erd-advertising.md](diagrams/database-erd-advertising.md) |
| 10 | Deployment architecture | [deployment-architecture.md](diagrams/deployment-architecture.md) |
| 11 | Authentication and authorization | [authorization-flow.md](diagrams/authorization-flow.md) |
| 12 | Media upload pipeline | [media-upload-flow.md](diagrams/media-upload-flow.md) |

## Changing the architecture

When an architectural decision changes, update the affected documents and diagrams in the same change, and update [AGENTS.md](../AGENTS.md) if a project rule changes.

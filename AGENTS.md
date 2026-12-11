# AGENTS.md: Kobbi project rules

These rules apply to every human and AI contributor. They preserve Kobbi's architecture. Do not change an established decision without updating the documentation in `docs/` in the same change.

## What Kobbi is

Kobbi is a multi-store marketplace. Independent sellers run stores, and buyers discover, compare, and buy products from any eligible store. One User account can buy and sell. Payments go through BACHs, seller proceeds are held in escrow until the buyer confirms receipt, and an immutable double-entry ledger is the financial source of truth.

## Repository map

| Path | Contents |
| --- | --- |
| `apps/api` | Laravel 13.46.0 API (PHP 8.5): all business rules. See `apps/api/AGENTS.md` |
| `apps/web` | Next.js 16.5.1 web app. See `apps/web/AGENTS.md` |
| `apps/mobile` | React Native 0.89.0 app. See `apps/mobile/AGENTS.md` |
| `packages/api-contracts` | Shared API request and response types |
| `packages/shared-types` | Shared frontend types |
| `packages/shared-config` | Shared frontend runtime configuration helpers |
| `packages/eslint-config`, `packages/typescript-config` | Shared tooling configuration |
| `infrastructure/` | Cloudflare, Docker, Nginx, PostgreSQL, Redis, monitoring |
| `docs/` | Architecture documentation and Mermaid diagrams (`docs/index.md`) |
| `scripts/` | Development, validation, and deployment scripts |

## Non-negotiable rules

1. Kobbi is a modular monolith.
2. Use Laravel 13.46.0.
3. Use PHP 8.5.x.
4. Use Next.js 16.5.1.
5. Use React Native 0.89.0.
6. Use PostgreSQL.
7. Use `User`, never `Student`.
8. Use `Services`, never `Modules`.
9. Keep business logic out of controllers.
10. Use commands for state-changing operations.
11. Use queries for read operations.
12. Use clear repository contracts.
13. Keep database access inside the repository layer.
14. Use dependency injection.
15. Do not create unnecessary abstractions.
16. Do not create unnecessary handler files.
17. Do not introduce microservices.
18. Enforce store tenant isolation.
19. A checkout must contain products from only one store.
20. Locked wallet funds cannot be withdrawn.
21. Financial records must be immutable and auditable.
22. Use integer minor currency units.
23. Verify payment events before updating financial balances.
24. Use idempotency for financial operations.
25. Use Cloudflare R2 through a storage abstraction.
26. Keep business logic out of the frontends. Web and mobile only display backend decisions.
27. Use descriptive function and file names.
28. Do not shorten names unnecessarily.
29. Do not create dead code.
30. Do not hardcode secrets or infrastructure configuration.
31. Preserve Laravel's native application lifecycle and conventions.
32. Do not modify existing working project files without a clear reason.
33. Every application-owned PHP directory must contain an `index.php` marker, including `commands/` and `queries/`.
34. PHP directory markers must not be treated as automatic autoloading mechanisms.
35. No file may exceed 250 lines. Split files before they reach the limit. The only exceptions are tool-generated files that cannot be split: lock files (`composer.lock`, `pnpm-lock.yaml`) and Xcode's `project.pbxproj`. `pnpm validate:structure` and the API architecture test enforce this.
36. Keep functions focused. Aim for fewer than 40 lines where practical.
37. Do not create empty implementations just to fill directories.
38. Write tests for critical business rules, especially tenant isolation, checkout, payment verification, ledger operations, escrow, and withdrawals.
39. Update relevant architecture documentation when changing an architectural decision.
40. Do not silently change the established naming or folder conventions.
41. Write no comments in source code or configuration files: no inline comments, block comments, docblocks, or annotation comments. Put explanations in `docs/` or in the relevant `README.md`. `index.php` markers contain only `<?php` and `declare(strict_types=1);`. The API architecture test fails if a PHP comment appears.

## How to apply the rules

- **CQRS layout:** `apps/api/app/Services/<Domain>/commands/<operation>.command.php` and `queries/<operation>.query.php`. Class names are `<Operation>Command` and `<Operation>Query`, each with one public method named after the operation. Run `composer dump-autoload` after adding or renaming service files, because `app/Services/` is in the Composer classmap. Details: `docs/architecture/cqrs-conventions.md`.
- **Tenancy:** load store-owned records by `(storeId, id)` through repositories, authorize with `verifyStoreMemberHasPermission`, and return 404 for other stores' records. Details: `docs/architecture/tenancy-architecture.md`.
- **Money:** use `App\Types\Money` in PHP, `*_minor` bigint columns in PostgreSQL, and `{ amountMinor, currency }` in the API and TypeScript.
- **Payments:** BACHs is integrated from its official documentation (<https://docs.bachs.io>) through **BACHs Connect**. Each store is a connected account that takes **direct charges** (`X-Account-Id`), Kobbi's commission is the `platform_fee`, and BACHs processing fees are always borne by the store (recovered by transfer when Kobbi's balance paid them). Kobbi covers store losses and keeps store payouts `manual`, which is how escrow is enforced. Never use destination charges, never invent endpoints or fields, and convert money only in `BachsAmountConverter`. Details: `docs/payments/payment-architecture.md`.
- **Configuration:** only `apps/api/config/*.php` may call `env()`. Business code reads configuration through `app/Configs`.
- **Reference implementation:** follow the `Users` service (contract, repository, DTOs, commands, queries, tests).

## Verification before finishing a change

```bash
pnpm validate:structure
pnpm validate:diagrams
pnpm validate:comments
cd apps/api && php artisan test
cd apps/web && npm run lint && npx tsc --noEmit
cd apps/mobile && npx tsc --noEmit
```

Do not claim that a check passed unless you ran it.

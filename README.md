# Kobbi

Kobbi is a multi-store marketplace. Independent sellers create and manage stores, and buyers discover, compare, buy, and track products from any eligible store. Payments are held in escrow until the buyer confirms receipt.

## Monorepo

| Path | Description |
| --- | --- |
| [`apps/api`](apps/api) | Laravel 13.46.0 API on PHP 8.5: the single source of business rules |
| [`apps/web`](apps/web) | Next.js 16.5.1 web application |
| [`apps/mobile`](apps/mobile) | React Native 0.89.0 mobile application |
| [`packages/`](packages) | Shared TypeScript contracts, types, configuration, and lint and TypeScript presets |
| [`infrastructure/`](infrastructure/index.md) | Cloudflare, Docker, Nginx, PostgreSQL, Redis, and monitoring |
| [`docs/`](docs/index.md) | Architecture documentation and Mermaid diagrams |
| [`scripts/`](scripts/index.md) | Development, validation, and deployment scripts |

## Requirements

- PHP 8.5 with `pdo_pgsql` and `redis`, plus Composer 2
- Node.js 22 or newer, and pnpm (via `npx pnpm` or Corepack)
- PostgreSQL and Redis (`infrastructure/docker/docker-compose.development.yml`)
- Android Studio and/or Xcode for mobile development

## Getting started

```bash
pnpm install
docker compose -f infrastructure/docker/docker-compose.development.yml --env-file .env up -d
cd apps/api && composer install && cp .env.example .env && php artisan key:generate && php artisan migrate
cd ../web && cp .env.example .env.local
cd ../.. && pnpm dev
```

## Validation

```bash
pnpm validate:structure
pnpm validate:diagrams
pnpm validate:comments
cd apps/api && php artisan test
pnpm typecheck
pnpm lint
```

Read [`AGENTS.md`](AGENTS.md) before contributing.

# Deployment architecture

Diagram: [deployment-architecture.md](../diagrams/deployment-architecture.md). Infrastructure files: [`infrastructure/`](../../infrastructure/index.md).

## Placement of services

| Service | Hosted on | Notes |
| --- | --- | --- |
| DNS | Cloudflare | Proxied records for the web and API hosts |
| TLS, CDN cache, basic WAF and rate rules | Cloudflare | Use what the current plan includes; see the limits below |
| Bot protection | Cloudflare Turnstile | Registration, login, password reset, and other abuse-prone forms |
| Object storage | Cloudflare R2 | Separate buckets for public media, private documents, and backups |
| Reverse proxy | VPS: Nginx | Origin TLS, routing by host, body size limits |
| Laravel API | VPS: PHP-FPM 8.5 | `apps/api` |
| Queue workers | VPS | `php artisan queue:work redis`, supervised |
| Scheduler | VPS | `php artisan schedule:work`, supervised |
| Next.js | VPS: Node.js | `next build` then `next start` behind Nginx. Cloudflare-hosted Next.js is not assumed |
| PostgreSQL | VPS or a managed provider | Private network only, encrypted backups to R2 |
| Redis | VPS | Private network only, password protected |
| Mobile apps | App Store and Google Play | Release builds point at the production API |
| Payments | BACHs (external) | Webhooks reach the API through Cloudflare and Nginx |

## Cloudflare service limits (verify before depending on them)

Cloudflare offerings and their free allowances change. Check the current documentation and the account dashboard before treating a feature as required.

- **R2** (checked December 2026, [pricing](https://developers.cloudflare.com/r2/pricing/)): the monthly free allowance covers 10 GB-month of Standard storage, 1 million Class A operations, and 10 million Class B operations. Egress to the internet is free. Usage above that is billed, and Infrequent Access storage has retrieval fees. A busy product catalogue will exceed the free allowance, so budget for R2 usage.
- **Turnstile:** has a free tier with limits on widgets and features. Confirm the current limits.
- **WAF custom rules and rate limiting rules:** the number of rules on the Free plan is limited. Keep application-level rate limiting in Laravel (Redis) as the authoritative control.
- **Workers, Pages, Images, and Stream** are not required by this architecture. Do not adopt them without a cost and limit review.

## Environments

`local` → `staging` → `production`. Each has its own database, Redis, R2 buckets, BACHs credentials (sandbox for non-production), and Cloudflare configuration.

BACHs: `local` and `staging` use `BACHS_API_BASE_URL=https://sandbox-api.bachs.io` with `sk_sandbox_` keys. `production` uses `https://api.bachs.io` with `sk_live_` keys. Each environment has its own webhook endpoint and signing secret (`BACHS_WEBHOOK_SECRET`). Use `bachs listen --forward-to localhost:8000/api/v1/webhooks/payments/bachs` to receive sandbox events locally.

## Release process (outline)

1. CI runs the validation scripts, API tests, and the web and mobile type checks.
2. The API deploys with `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `config:cache`, `route:cache`, `event:cache`, and a graceful restart of PHP-FPM and the queue workers.
3. The web app deploys with `next build` and a restart of the Node process.
   - Vercel preview builds use the Root Directory `apps/web`. `apps/web/vercel.json` installs with pnpm 12.29.0, because Vercel otherwise picks its package manager from the lockfiles it finds. The repository uses pnpm only: do not commit a `package-lock.json`, or Vercel switches to npm, which cannot install the pnpm workspace. Remove `--no-frozen-lockfile` once a full `pnpm-lock.yaml` is committed.
4. Mobile release builds go to the app stores separately.

Deployment scripts belong in `scripts/deployment/`. Container definitions belong in `infrastructure/docker/`.

## Runtime configuration, queues and scheduling

Laravel reads environment variables only in `apps/api/config/`; application services read resolved values through `apps/api/app/Configs/`. The production example uses PostgreSQL, Redis for sessions and cache, and Redis queues. Production deployments must provide distinct credentials and resources per environment.

The API queue connection is selected with `QUEUE_CONNECTION` and defaults to Laravel's database driver when unset. The checked-in production environment example selects Redis. Run a supervised worker with `php artisan queue:work redis`; configure restart and graceful termination as part of the host process manager. This repository does not currently contain a process-manager definition, so worker supervision remains a deployment setup requirement.

The scheduler entry point is `routes/console.php`. It currently contains only Laravel's sample `inspire` command and registers no scheduled application work. `php artisan schedule:work` can run the scheduler process, but no application task will run until a command is registered. A production process-manager definition for the scheduler is also not checked in.

Tests use isolated in-memory SQLite, array cache and sessions, and synchronous queues through `phpunit.xml`. GitHub Actions overrides the database to an isolated PostgreSQL service and keeps cache and sessions in array stores and the queue synchronous. These settings keep CI independent of external Redis and prevent jobs from escaping the test process.

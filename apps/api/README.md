# Kobbi API

The Laravel 13.46.0 API for the Kobbi multi-store marketplace. It runs on PHP 8.5, PostgreSQL, and Redis.

- Architecture: [`../../docs/architecture/backend-architecture.md`](../../docs/architecture/backend-architecture.md)
- Rules: [`AGENTS.md`](AGENTS.md)
- API conventions: [`../../docs/api/api-overview.md`](../../docs/api/api-overview.md)

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
php artisan queue:work redis
```

PostgreSQL and Redis can be started with `infrastructure/docker/docker-compose.development.yml`.

## Tests

```bash
php artisan test
```

The suites are `Unit`, `Feature`, and `Architecture`. The default test database is in-memory SQLite. Tests for PostgreSQL-specific constraints must run against PostgreSQL by setting `DB_CONNECTION=pgsql` and a dedicated test database.

# AGENTS.md: Kobbi API (Laravel)

The root `AGENTS.md` rules apply here too. This file adds the API-specific rules.

## Stack

- Laravel `13.46.0`, pinned exactly in `composer.json`. Do not upgrade or downgrade it without an explicit decision.
- PHP `^8.5`. `config.platform.php` is `8.5.0`, so Composer resolves dependencies for PHP 8.5.
- PostgreSQL (`DB_CONNECTION=pgsql`), Redis for cache, queues, sessions, and locks, and Sanctum for authentication.

## Layout

- Centralized layers live in `app/` (Apis, Configs, Constants, Controllers, Databases, Dtos, Enums, Errors, Events, Exceptions, Interfaces, Jobs, Listeners, Mappers, Middlewares, Models, Notifications, Policies, Providers, Repositories, Resources, Rules, Services, Types, Utils, Validators).
- Business domains live in `app/Services/<Domain>/` with `commands/` and `queries/`. Add `dtos/`, `interfaces/`, `validators/`, `mappers/`, `enums/`, `errors/`, or `events/` only when they are needed.
- Every directory under `app/` contains an `index.php` marker with exactly:

  ```php
  <?php

  declare(strict_types=1);
  ```

  Markers are never required or included.
- `app/Services/` is in the Composer classmap because of the `.command.php`, `.query.php`, and `.dto.php` file names. Run `composer dump-autoload` after adding, renaming, or removing those files.
- Laravel entry points stay untouched: `public/index.php`, `artisan`, `bootstrap/app.php`, `bootstrap/providers.php`.
- Domain migrations go in `database/migrations/<domain>/`. `AppServiceProvider` loads these folders.

## Rules

- A controller validates (form request), authorizes (policy), calls exactly one command or query, and returns a resource. No queries, Eloquent calls, or calculations in controllers.
- Commands and queries depend on `app/Interfaces` contracts. Bind implementations in `App\Providers\AppServiceProvider::$bindings`.
- Store-owned repository methods always take `storeId`.
- Financial commands use database transactions, row locks, idempotency keys, and ledger postings through the Wallets service only.
- Throw subclasses of `App\Exceptions\KobbiApplicationException` for expected failures. Add their codes to `App\Errors\ApplicationErrorCode` only when the code is raised.
- Use UUID primary keys (`HasUuids`, `uuid('id')->primary()`, `foreignUuid`).
- No comments anywhere: no `//`, `#`, `/* */`, or `/** */`, including PHPDoc.
- No file over 250 lines. Split a class, test, or document before it reaches the limit.
- `tests/Architecture/SourceFileRulesTest.php` enforces both rules for `app`, `bootstrap`, `config`, `database`, `routes`, and `tests`.
- BACHs is called only through `app/Apis/Bachs` adapters behind `app/Interfaces` contracts. Tests fake HTTP with `Http::fake()` and `Http::preventStrayRequests()`. Never call the real sandbox from the test suite.

## Commands

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan test
php artisan test --testsuite=Architecture
composer dump-autoload
```

The required business-rule test list is in `tests/index.md`.

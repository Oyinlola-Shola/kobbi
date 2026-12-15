# CQRS conventions

## Layout

```
app/Services/<Domain>/
├── index.php                      directory marker
├── README.md                      for important domains
├── commands/
│   ├── index.php
│   └── <operation>.command.php    one state-changing operation
├── queries/
│   ├── index.php
│   └── <operation>.query.php      one read operation
└── (only when needed) interfaces/ dtos/ validators/ mappers/ enums/ errors/ events/
                                   each with its own index.php
```

## Commands

- A command changes state: it creates, updates, deletes, transitions, or posts records.
- The file is `<camelCaseOperation>.command.php`, the class is `<PascalCaseOperation>Command`, and the namespace is `App\Services\<Domain>\Commands`.
- A command has one public method, named after the operation (for example `CreateUserCommand::createUser()`). Do not use generic names such as `handle()`, `run()`, or `execute()`.
- Dependencies (repository contracts, other commands and queries) are constructor-injected.
- Financial commands follow the [idempotency architecture](idempotency-architecture.md), run inside a database transaction, and lock the rows they change.

## Queries

- A query only reads. It never writes, dispatches state-changing jobs, or mutates models.
- The file is `<camelCaseOperation>.query.php`, the class is `<PascalCaseOperation>Query`, and the namespace is `App\Services\<Domain>\Queries`.
- It has one public method named after the operation (for example `GetUserByEmailQuery::getUserByEmail()`).
- Store-private queries take the `storeId` explicitly and always pass it to the repository.

## Example

`app/Services/Users/commands/createUser.command.php`:

```php
namespace App\Services\Users\Commands;

final class CreateUserCommand
{
    public function __construct(private readonly UserRepositoryInterface $userRepository) {}

    public function createUser(CreateUserData $createUserData): User
    {
        return $this->userRepository->createUser($createUserData);
    }
}
```

Controllers resolve commands and queries through dependency injection:

```php
public function storeUser(CreateUserRequest $request, CreateUserCommand $createUserCommand): UserResource
{
    return new UserResource($createUserCommand->createUser($request->toCreateUserData()));
}
```

## Shared definitions and reuse

| Layer | Responsibility |
| --- | --- |
| `app/Constants` | Shared limits, defaults, field maps, protocol values and validation text |
| `app/Errors` | Reusable application failures and the existing `ApplicationErrorCode` registry |
| `app/Enums` | Business enums, including `UserDisplayTheme` |
| `app/Mappers` | Transport/database conversions |
| `app/Interfaces` | Repository and integration contracts |
| Service `dtos/` | Typed operation data, not mapping or database logic |

Search the owning layer before adding a definition. Reuse existing errors,
constants, enums and mappers instead of declaring copies inside commands,
queries, controllers, repositories or DTOs.

Reusable account defaults, field maps and limits live in `app/Constants`; business
enums live in `app/Enums`. Reusable application error codes and validation messages
live in `app/Errors`; domain failures extend `app/Exceptions/KobbiApplicationException`.
Native HTTP failures retain their Symfony bases. HTTP statuses reuse Symfony constants.
The existing `ApplicationErrorCode` remains the centralized error registry.
Transport/database conversions belong in injected `app/Mappers` classes, not DTOs.
DTOs carry data; repositories perform database access and use the shared mapper.
Changing persisted enum values or schema-related constants requires a new migration
for deployed databases, not merely changing the application value.
TypeScript category folders use `index.ts` barrels re-exported by the package entry point.
PHP directories use markers and Composer autoloading, not exporting/include barrels.
BACHs protocol values, provider names/failure codes, money arithmetic constants
and shared pagination limits also live in `app/Constants`; consumers import them.

## Index files and autoloading

Every application-owned PHP directory has an `index.php` marker. PHP does not
have JavaScript-style exports: Composer exposes its classes through PSR-4 and
the service classmap. Markers must not include files or implement another loader.
Each TypeScript module folder has an `index.ts` exposing its public files;
the package entry point re-exports its category barrels. Type-only definitions
use `export type`; runtime values use normal exports.

The `.command.php` and `.query.php` file names do not follow PSR-4. `apps/api/composer.json` therefore registers `app/Services/` in the Composer **classmap**:

```json
"autoload": {
    "psr-4": { "App\\": "app/" },
    "classmap": ["app/Services/"]
}
```

- After adding, renaming, or removing a class file under `app/Services/`, run `composer dump-autoload`.
- Classes outside `app/Services/` follow normal PSR-4 file names (`app/Repositories/EloquentUserRepository.php`).
- The `index.php` markers contain only `<?php` and `declare(strict_types=1);`. They declare no classes and are never `require`d. Composer scans them, finds no classes, and skips them. Never write a loader that includes every PHP file.
- No comments are written in PHP files. Explanations belong in this documentation or in service `README.md` files.

## No handler files

Do not create separate `*Handler` classes, buses, or mediators for commands and queries. The command or query class *is* the operation. Add a bus only if a real requirement appears, such as cross-cutting command middleware.

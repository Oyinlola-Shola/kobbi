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
- Financial commands run inside a database transaction, take an idempotency key, and lock the rows they change.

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

## Autoloading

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

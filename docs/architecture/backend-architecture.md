# Backend architecture

The API is a standard Laravel 13.46.0 application in `apps/api`, organized into centralized layers plus CQRS business services. Laravel's own entry points are unchanged: `public/index.php`, `artisan`, `bootstrap/app.php`, `bootstrap/providers.php`, `config/`, `routes/`, `database/`, and `storage/`.

## Layers in `app/`

| Directory | Namespace | Responsibility |
| --- | --- | --- |
| `Apis/` | `App\Apis` | External provider adapters (BACHs, Cloudflare R2) implementing `Interfaces/` contracts |
| `Configs/` | `App\Configs` | Typed readers over `config/*.php`; business code never calls `env()` |
| `Constants/` | `App\Constants` | Non-enum constants (cache prefixes, queue names) |
| `Controllers/Api/V1/` | `App\Controllers\Api\V1` | Thin JSON controllers for `/api/v1` |
| `Controllers/Web/` | `App\Controllers\Web` | Rare browser-facing Laravel routes |
| `Databases/` | `App\Databases` | Transaction and row-locking helpers for repositories |
| `Dtos/` | `App\Dtos` | Shared DTOs |
| `Enums/` | `App\Enums` | Shared backed enums |
| `Errors/` | `App\Errors` | Error codes and messages for API responses |
| `Events/`, `Listeners/` | `App\Events`, `App\Listeners` | Shared domain events and their side effects |
| `Exceptions/` | `App\Exceptions` | Typed exceptions rendered consistently in `bootstrap/app.php` |
| `Interfaces/` | `App\Interfaces` | Repository, payment provider, and media storage contracts |
| `Jobs/` | `App\Jobs` | Queued work |
| `Mappers/` | `App\Mappers` | Model ↔ DTO ↔ response transformations, where non-trivial |
| `Middlewares/` | `App\Middlewares` | Request context, store context, idempotency, Turnstile |
| `Models/` | `App\Models` | Eloquent models and relationships only |
| `Notifications/` | `App\Notifications` | Laravel notifications |
| `Policies/` | `App\Policies` | Ownership, store membership and permission, administration |
| `Providers/` | `App\Providers` | Container bindings of contracts to implementations |
| `Repositories/` | `App\Repositories` | All database access, scoped by `store_id` for store-owned data |
| `Resources/` | `App\Resources` | API response formatting |
| `Rules/` | `App\Rules` | Custom validation rules |
| `Services/` | `App\Services\<Domain>` | Business domains with `commands/` and `queries/` |
| `Types/` | `App\Types` | Value types such as `Money` |
| `Utils/` | `App\Utils` | Small pure helpers |
| `Validators/` | `App\Validators` | Form requests |

Every application-owned directory has an `index.php` marker that contains only `<?php` and `declare(strict_types=1);`. Markers are never `require`d. Each directory's purpose is documented in this table and in [service-boundaries.md](service-boundaries.md). See [cqrs-conventions.md](cqrs-conventions.md#autoloading).

## Dependency direction

```
Controllers → Validators, Dtos, Policies → Services (commands/queries) → Interfaces
                                                                      ↑
                                         Repositories, Apis (implementations bound in Providers)
```

- Controllers never call repositories or Eloquent directly.
- Commands and queries depend on interfaces, never on concrete repositories or provider SDKs.
- Models never call services.
- A service may call another service's **query** to read data it does not own. It must not write another service's tables directly; it calls that service's **command** instead.

## Reference implementation

The `Users` service is the working reference for these conventions:

- `app/Interfaces/UserRepositoryInterface.php`: the repository contract.
- `app/Repositories/EloquentUserRepository.php`: the Eloquent implementation, bound in `AppServiceProvider`.
- `app/Services/Users/dtos/createUserData.dto.php`: the input DTO.
- `app/Services/Users/commands/*.command.php`: create, update, and delete.
- `app/Services/Users/queries/*.query.php`: get a user, list users, and get a user by email.
- `tests/Feature/Services/Users/`: the behaviour tests.

Other infrastructure contracts already in place:

- `PaymentProviderInterface`, `VirtualAccountProviderInterface`, with explicit BACHs adapters in `app/Apis/Bachs/`. The adapters are deliberately unconfigured until the official API documentation is supplied.
- `MediaStorageInterface`, with `CloudflareR2MediaStorage` in `app/Apis/CloudflareR2/` built on Laravel's S3 filesystem driver.
- `App\Types\Money`: an integer minor-unit money value.

## Error responses

API errors use one envelope:

```json
{ "error": { "code": "MIXED_STORE_CHECKOUT_REJECTED", "message": "A checkout may contain products from exactly one store.", "details": {} } }
```

Typed exceptions in `app/Exceptions` carry an error code from `app/Errors` and an HTTP status. `bootstrap/app.php` renders all `api/*` exceptions as JSON.

## Testing

`tests/Unit`, `tests/Feature`, and `tests/Architecture` are separate PHPUnit suites. Architecture tests enforce the structural rules (markers, no `Modules`, no `Student`, thin controllers). Critical business rules need tests when they are implemented. The required list is in [`apps/api/tests/index.md`](../../apps/api/tests/index.md).

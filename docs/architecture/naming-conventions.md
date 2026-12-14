# Naming conventions

Names must say exactly what something is or does. Longer is fine; ambiguous is not. Never shorten a name only to make it shorter.

## Terminology

- `User` is the only person model. Never introduce `Student`, `Customer`, or `Seller` models. Buyer and seller are **roles a User plays**. Ownership is represented by `stores.owner_user_id` and membership by `store_members`.
- Business domains are `Services`, never `Modules`.
- Use `Store`, not `Shop`, `Vendor`, or `Tenant`, in code and APIs.

## PHP files and classes

| Kind | File | Class | Namespace |
| --- | --- | --- | --- |
| Command | `createUser.command.php` | `CreateUserCommand` | `App\Services\Users\Commands` |
| Query | `getUserByEmail.query.php` | `GetUserByEmailQuery` | `App\Services\Users\Queries` |
| Service DTO | `createUserData.dto.php` | `CreateUserData` | `App\Services\Users\Dtos` |
| Repository contract | `UserRepositoryInterface.php` | `UserRepositoryInterface` | `App\Interfaces` |
| Repository | `EloquentUserRepository.php` | `EloquentUserRepository` | `App\Repositories` |
| Provider adapter | `BachsPaymentProvider.php` | `BachsPaymentProvider` | `App\Apis\Bachs` |
| Policy | `StorePolicy.php` | `StorePolicy` | `App\Policies` |
| Resource | `UserResource.php` | `UserResource` | `App\Resources` |

Within `app/Services/<Domain>/` the subdirectories are lowercase (`commands`, `queries`, `dtos`) and their namespace segments are PascalCase (`Commands`, `Queries`, `Dtos`).

More examples:

```
createStore.command.php            getStore.query.php
updateStore.command.php            getStoreProducts.query.php
createProduct.command.php          getProduct.query.php
publishProduct.command.php         getStoreProductCatalog.query.php
createOrder.command.php            getOrder.query.php
confirmOrderReceipt.command.php    getStoreOrders.query.php
```

## Functions and methods

Use descriptive camelCase:

```
calculatePlatformCommission()
calculateWithdrawableWalletBalance()
releaseEscrowFundsAfterBuyerConfirmsReceipt()
verifyStoreMemberHasPermission()
getRankedMarketplaceProducts()
reconcileVirtualAccountTransaction()
```

Avoid `run()`, `process()`, `handle()`, `do()`, `execute()`, `getData()`, `save()`, and a bare `update()`. The exception is framework-mandated method names, such as `handle()` on middleware and jobs or `rules()` on form requests.

Avoid file names such as `process.php`, `manage.php`, `helper.php`, `common.php`, and `data.php`.

Keep functions focused, aiming for under 40 lines. No file may exceed 250 lines (see rule 35 in the root `AGENTS.md`).

## Database

- Tables are plural snake_case (`store_members`). Columns are snake_case.
- Money columns end in `_minor` and hold integers (`total_minor`). Each has a `currency` column.
- Foreign keys are `<singular>_id` (`store_id`). When the meaning is not obvious, name the role (`owner_user_id`, `buyer_user_id`).

## TypeScript

- Components are PascalCase files (`ProductCard.tsx`). Hooks are `useSomething.ts`. Other modules are camelCase (`getMarketplaceHomepage.ts`).
- Feature folders are kebab-case or lowercase plural nouns matching the business domain (`carts`, `wallets`, `advertising`).
- API client functions mirror backend operations (`getStoreProducts`, `createCheckout`).

## Reusable declarations and directory exports

- Put reusable error classes in `errors/`, named constants and option lists in `constants/`, runtime enums in `enums/`, and reusable TypeScript shapes in `types/`. Reuse existing API-contract enums instead of redeclaring them in a frontend.
- Keep mutable state, React contexts and component-specific rendering styles with their implementation. They are not reusable constants.
- TypeScript source-module folders expose their public modules through `index.ts`. Export types with `export type`; do not export tests, generated files, native entry points or framework route files.
- Keep imports directed at the owning layer. A leaf implementation must not import its own feature's root barrel, which would introduce cycles through its screens.
- PHP directories retain `index.php` markers only. Composer owns PHP class loading; markers must not include, require or export application classes.

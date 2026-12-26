# Tenancy architecture

Diagram: [tenancy-relationships.md](../diagrams/tenancy-relationships.md). Detailed rules: [multi-store-tenancy.md](../tenancy/multi-store-tenancy.md).

Kobbi is a **multi-store marketplace**, not a SaaS product where each tenant is an isolated customer. Buyers move freely across all stores. Sellers see only the private data of the stores they are authorized for.

## Model

| Concept | Representation |
| --- | --- |
| Person | `users`: one account for buying and selling |
| Store ownership | `stores.owner_user_id`; one User can own many stores |
| Store membership | `store_members (store_id, user_id, store_role_id, status)`, unique per `(store_id, user_id)` |
| Roles | `store_roles`: system roles (`owner`, `manager`, `inventory_manager`, `order_manager`, `finance_manager`) plus optional store-defined roles |
| Permissions | `store_permissions` and `store_role_permissions`, for example `products.manage`, `inventory.manage`, `orders.manage`, `finance.view`, `finance.withdraw`, `advertising.manage`, `members.manage`, `settings.manage` |
| Tenant boundary | `store_id` on every store-owned row |

The store owner also has a `store_members` row with the `owner` role, so one code path checks permissions for everyone. Ownership transfer is a separate, audited command.

There is no `is_seller` flag. Whether a User can act for a store depends only on an active membership in that store with the required permission.

## Isolation strategy

- **Shared PostgreSQL database.** There are no per-store databases or schemas.
- **Repository scoping.** Every repository method for store-owned data takes a `storeId` and filters by it. Methods such as `findProduct($productId)` that could return another store's private record are not allowed for store-private access.
- **Policies.** Every protected store operation calls `verifyStoreMemberHasPermission(user, store, permission)` through a policy.
- **Database constraints.** Composite foreign keys make cross-store references impossible. See [database-architecture.md](../database/database-architecture.md#tenant-integrity-constraints).
- **Responses.** A record in another store returns 404, not 403, so its existence is not revealed.

## Public vs private store data

| Public marketplace data | Private store data |
| --- | --- |
| Published store profile (name, handle, logo, cover, description, location, rating, verification badge) | Store settings, members, roles |
| Published products, variants, current prices, active discounts, an in-stock flag | Exact stock counts, stock movements, cost data |
| Public reviews and answers | Orders, buyer delivery details |
| Sponsored labels on promoted items | Wallet balances, ledger, virtual account details, withdrawals |
| | Campaign budgets and performance |

Public data is served by dedicated marketplace queries (for example `getPublicStoreProfile`, `getMarketplaceProduct`), which select only public columns. Private data is served only by store-scoped queries behind policies.

## Implemented membership boundary

The current implementation stores custom role permissions as a JSON array on
`store_roles`. The owner is identified by both the store owner ID and an active
owner membership. Other active members receive permissions from a role belonging
to the same store. The `verifyStoreMemberHasPermission` repository method checks
this boundary. The composite role foreign key prevents cross-store assignments.

Role and member changes lock the store during writes. Delegation is limited to
permissions held by the actor. Invitations use expiring, hashed single-use
tokens and require the recipient's verified email. Ownership transfer and the
additional finance and order permissions in the target model remain planned.

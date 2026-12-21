# Tenancy architecture

Diagram: [tenancy-relationships.md](../diagrams/tenancy-relationships.md). Detailed rules: [multi-store-tenancy.md](../tenancy/multi-store-tenancy.md).

Kobbi is a **multi-store marketplace**, not a SaaS product where each tenant is an isolated customer. Buyers move freely across all stores. Sellers see only the private data of the stores they are authorized for.

## Model

| Concept | Representation |
| --- | --- |
| Person | `users`: one account for buying and selling |
| Store ownership | `stores.owner_user_id`; one User can own many stores |
| Store identity and appearance | Unique `stores.slug`; theme template and color theme use shared enums and are editable by the active owner only |
| Store membership | `store_members (store_id, user_id, role, status)`, unique per `(store_id, user_id)` |
| Roles | `store_roles`: system roles (`owner`, `manager`, `inventory_manager`, `order_manager`, `finance_manager`) plus optional store-defined roles |
| Permissions | `store_permissions` and `store_role_permissions`, for example `products.manage`, `inventory.manage`, `orders.manage`, `finance.view`, `finance.withdraw`, `advertising.manage`, `members.manage`, `settings.manage` |
| Tenant boundary | `store_id` on every store-owned row |

The store owner also has a `store_members` row with the `owner` role, so one code path checks permissions for everyone. The API seeds per-store system roles and their grants from `StoreRolePermissionDefaults`; permission identifiers are `StorePermission` enum cases. Ownership transfer is a separate, audited command.

Pending staff invitations are scoped by store and email. The database stores only a SHA-256 token hash and enforces one pending invitation per store/email. Invitations expire after 72 hours, and accepting requires a verified account with the invited email. Acceptance consumes the invitation and activates membership in one transaction.

There is no `is_seller` flag. Whether a User can act for a store depends only on an active membership in that store with the required permission.

## Isolation strategy

- **Shared PostgreSQL database.** There are no per-store databases or schemas.
- **Repository scoping.** Every repository method for store-owned data takes a `storeId` and filters by it. Methods such as `findProduct($productId)` that could return another store's private record are not allowed for store-private access.
- **Policies.** `StorePolicy` calls the repository-backed `verifyStoreMemberHasPermission(user, store, permission)` query. Every protected store operation must authorize through this policy before use; existing store verification endpoints still use their owner-scoped repositories until they are migrated to membership permissions.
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

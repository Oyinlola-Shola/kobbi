# Multi-store tenancy

Architecture summary: [tenancy-architecture.md](../architecture/tenancy-architecture.md). Diagram: [tenancy-relationships.mmd](../diagrams/tenancy-relationships.mmd).

## Relationships

- A User can own many stores (`stores.owner_user_id`).
- A User can be a member of many stores (`store_members`).
- A store has many members, each with exactly one store role.
- A store has its own products, inventory, orders, settings, wallet, virtual account relationships, and advertising campaigns, all carrying its `store_id`.
- Every User can buy from any store, including stores they manage. Purchases follow the same checkout and escrow rules.

## Authorization checklist for every store-owned operation

1. Authenticate the User (Sanctum).
2. Resolve the store from the route (`{storeId}`). Never take the store from the request body or from a "current store" session value alone.
3. Load the target resource **through a repository method scoped by `storeId`**. If it is not found, return 404.
4. Authorize through a policy that calls `verifyStoreMemberHasPermission(user, store, permission)`.
5. Pass `storeId` explicitly into the command or query DTO.
6. Write an audit log for sensitive actions (members, finance, settings, withdrawals).

## Isolation examples

| Scenario | Protection |
| --- | --- |
| Store A owner requests a store B order | Repository scope returns nothing, so 404 |
| An inventory manager requests a withdrawal | Policy: missing `finance.withdraw`, so 403 |
| A seller edits a product id from another store under their own store URL | Repository scope returns nothing, so 404 |
| A user reads another store's wallet | Not a member, so 403 or 404 |
| A campaign promotes another store's product | Validation plus the composite foreign key `(promoted_product_id, store_id)` |
| An order item references another store's variant | Composite foreign key `(product_variant_id, store_id)` |

## Administrators

Platform administrators are not store members. Administrative access uses separate platform permissions, checked by administration policies, and every administrative action is audit-logged. Administrator access to store-private data is read-mostly and must be justified (moderation, disputes, fraud).

## Tests required

When the domains are implemented, tenant isolation must have tests: cross-store reads and writes are rejected, permission checks apply per role, and a member of one store gets no access to another. See `apps/api/tests/index.md`.

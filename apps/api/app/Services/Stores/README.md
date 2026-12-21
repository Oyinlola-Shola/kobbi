# Stores service

The initial foundation creates draft stores for authenticated users and lists
only stores where the requesting user has an active owner membership. Store
and owner membership are written atomically. This does not enable publication,
selling, BACHs onboarding, or verification.

## Responsibility

Creates draft store records and active owner memberships atomically. Store
public storefront reads, publication, suspension and wallets are not implemented.
Store name settings and owner-only appearance use the separate StoreSettings service.

## Data ownership

`stores`, `store_members`

## Commands

- `createStore` (draft store and owner membership)

## Queries

- `listOwnedStores` (active owner memberships only)

## Dependencies

The implemented foundation uses `StoreRepositoryInterface` → `EloquentStoreRepository`. Wallets, media and public profiles remain future integrations. Connected accounts and verification have separate services. Store slugs and appearance are persisted on store records.

## Events

- `StoreCreated` (planned)

## Authorization boundaries

Any authenticated User can create a draft store. The owner is derived from the authenticated request, not client input. The owner membership query is scoped in the repository. Public reads, publication and selling operations are not exposed.

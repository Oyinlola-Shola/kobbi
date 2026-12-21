# Stores service

The initial foundation creates draft stores for authenticated users and lists
only stores where the requesting user has an active owner membership. Store
and owner membership are written atomically. This does not enable publication,
selling, BACHs onboarding, or verification.

## Responsibility

Creates draft store records and active owner memberships atomically. Store
profiles, publication, suspension, wallets, and settings are not implemented.

## Data ownership

`stores`, `store_members`

## Commands

- `createStore` (draft store and owner membership)

## Queries

- `listOwnedStores` (active owner memberships only)

## Dependencies

The implemented foundation uses `StoreRepositoryInterface` → `EloquentStoreRepository`. Wallets, settings, media, connected accounts, and verification remain future integrations and are not provisioned here.

## Events

- `StoreCreated` (planned)

## Authorization boundaries

Any authenticated User can create a draft store. The owner is derived from the authenticated request, not client input. The owner membership query is scoped in the repository; no public reads, member management, publication, or selling operations are exposed.

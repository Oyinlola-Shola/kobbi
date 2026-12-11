# Stores service

## Responsibility

Creates and manages stores, their public profiles, publication, and suspension. Store creation also creates the owner's `store_members` row (owner role), the store wallet, and default settings in one transaction.

## Data ownership

`stores`

## Commands

- `createStore`
- `updateStore`
- `publishStore`
- `suspendStore` (administration)
- `transferStoreOwnership`

## Queries

- `getStore`
- `getPublicStoreProfile`
- `getUserOwnedStores`
- `getUserStoreMemberships`

## Dependencies

StoreMembers (owner membership), Wallets (store wallet), StoreSettings, media storage for logo and cover.

## Events

- `StoreCreated`
- `StorePublished`
- `StoreSuspended`

## Authorization boundaries

Any authenticated User can create a store. Updates need `settings.manage`, ownership transfer needs the owner, and suspension needs administration. Public profile queries return only public columns.
